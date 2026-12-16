<?php

namespace App\Services;

use App\Events\WorkSessionStatusChanged;
use App\Mail\WorkClockMessage;
use App\Models\Event;
use App\Models\WorkSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class WorkClockAutoStop
{
    public const HOURS = 14;
    public const DURATION = '14:00:00';

    public function sweep(): bool
    {
        $now = Carbon::now();
        $cutoff = $now->copy()->subRealHours(self::HOURS);
        $success = true;
        WorkSession::query()->where('status', 'W trakcie pracy')->whereNull('event_stop_id')
            ->whereHas('eventStart', fn ($query) => $query->where('time', '<=', $cutoff))
            ->select('id')->eachById(function (WorkSession $candidate) use ($now, &$success) {
                try {
                    DB::transaction(function () use ($candidate, $now) {
                        $session = WorkSession::query()->lockForUpdate()->find($candidate->id);
                        if ($session) {
                            $this->closeIfExpired($session, $now);
                        }
                    }, 3);
                } catch (Throwable $exception) {
                    $success = false;
                    report($exception);
                }
            });

        WorkSession::query()->where('auto_stop_mail_pending', true)
            ->select('id')->eachById(function (WorkSession $candidate) use (&$success) {
                try {
                    $this->sendPendingNotice($candidate->id);
                } catch (Throwable $exception) {
                    $success = false;
                    report($exception);
                }
            });

        return $success;
    }

    // The caller holds the session row lock until the transaction commits.
    public function closeIfExpired(WorkSession $session, Carbon $now): bool
    {
        if ($session->status !== 'W trakcie pracy' || $session->event_stop_id !== null) {
            return false;
        }

        $start = $session->eventStart()->lockForUpdate()->first();
        if (!$start?->time) {
            return false;
        }

        $startedAt = Carbon::parse($start->time);
        $endedAt = $startedAt->copy()->addRealHours(self::HOURS);
        if ($endedAt->gt($now)) {
            return false;
        }

        $stop = Event::create([
            'time' => $endedAt,
            'location_id' => null,
            'device' => '',
            'event_type' => 'stop',
            'user_id' => $session->user_id,
            'company_id' => $session->company_id,
            'created_user_id' => null,
        ]);
        if (!$stop->exists || !$session->forceFill([
            'event_stop_id' => $stop->id,
            'status' => 'Praca zakończona',
            'time_in_work' => self::DURATION,
            'auto_stopped_at' => $endedAt,
            'auto_stop_mail_pending' => $session->user_id !== null,
        ])->save()) {
            throw new RuntimeException('Automatic work clock stop was not saved');
        }

        if ($session->user_id !== null) {
            DB::afterCommit(function () use ($session, $startedAt, $endedAt) {
                try {
                    event((new WorkSessionStatusChanged(
                        userId: (int) $session->user_id,
                        workSessionId: (int) $session->id,
                        status: $session->status,
                        startTime: $startedAt->toIso8601String(),
                        endTime: $endedAt->toIso8601String(),
                        automatic: true,
                    ))->dontBroadcastToCurrentUser());
                } catch (Throwable $exception) {
                    report($exception);
                }
            });
        }

        return true;
    }

    private function sendPendingNotice(int $id): void
    {
        DB::transaction(function () use ($id) {
            $session = WorkSession::query()->lockForUpdate()->find($id);
            if (!$session?->auto_stop_mail_pending) {
                return;
            }

            $address = $session->user->email;
            if (filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $endedAt = Carbon::parse($session->auto_stopped_at);
                $sent = Mail::to($address)->send(new WorkClockMessage(
                    mailSubject: 'WIBEST RCP – zegar zatrzymany po ' . self::HOURS . ' godzinach',
                    category: 'Powiadomienie o czasie pracy',
                    heading: 'Zegar został automatycznie zatrzymany',
                    summary: 'Sesja osiągnęła limit ' . self::HOURS . ' godzin. Jeśli zapisany czas różni się od Twoich godzin pracy, skontaktuj się z przełożonym w celu korekty.',
                    details: [
                        'Rozpoczęcie pracy' => $endedAt->copy()->subRealHours(self::HOURS)->format('d.m.Y H:i'),
                        'Zatrzymanie zegara' => $endedAt->format('d.m.Y H:i'),
                        'Zapisany czas' => self::HOURS . ' godz.',
                        'Numer sesji RCP' => $session->id,
                    ],
                    dashboardUrl: route('dashboard'),
                ));
                if (!$sent) {
                    throw new RuntimeException('Automatic work clock stop mail was not sent');
                }
            } else {
                Log::warning('Automatic work clock stop: no email address', ['work_session_id' => $id]);
            }

            if (!WorkSession::query()->whereKey($id)->toBase()->update(['auto_stop_mail_pending' => false])) {
                throw new RuntimeException('Automatic work clock stop mail status was not saved');
            }
        });
    }
}
