<?php

namespace App\Http\Controllers\RCP;

use App\Events\WorkSessionStatusChanged;
use App\Http\Controllers\Controller;
use App\Jobs\SendDelayed;
use App\Jobs\SendNow;
use App\Models\Event;
use App\Models\Leave;
use App\Models\Location;
use App\Models\User;
use App\Models\WorkBlock;
use App\Models\WorkSession;
use App\Services\WorkClockAlerts;
use App\Services\WorkClockAutoStop;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class WorkSessionController extends Controller
{
    public function __construct(private WorkClockAlerts $alerts, private WorkClockAutoStop $autoStop) {}

    public function startWork(Request $request): JsonResponse
    {
        return $this->saveClock($request, 'start');
    }

    public function stopWork(Request $request): JsonResponse
    {
        return $this->saveClock($request, 'stop');
    }

    private function saveClock(Request $request, string $action): JsonResponse
    {
        $locationData = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lon' => ['nullable', 'numeric', 'between:-180,180'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);

        $written = false;
        try {
            $result = DB::transaction(function () use ($request, $action, &$written) {
                $written = false;
                $result = $action === 'start'
                    ? $this->performStart($request->user())
                    : $this->performStop($request->user());
                $written = is_array($result);

                return $result;
            }, 3);
        } catch (Throwable $exception) {
            $code = $written ? 'save_unconfirmed' : 'save_failed';
            $sqlState = (string) $exception->getCode();
            $reason = match (true) {
                $written => 'Baza nie potwierdziła zatwierdzenia zapisu. Sprawdzamy stan zegara.',
                in_array($sqlState, ['40001', '1205', '1213'], true) =>
                    'Baza danych była zajęta. Nie zapisano sesji i zdarzenia.',
                str_starts_with($sqlState, '08') || in_array($sqlState, ['2002', '2006', '2013'], true) =>
                    'Nie udało się połączyć z bazą danych podczas zapisu.',
                str_starts_with($sqlState, '23') =>
                    'Baza danych odrzuciła zapis sesji lub zdarzenia z powodu niespójnych danych.',
                default => 'Wystąpił błąd bazy danych podczas zapisu sesji i zdarzenia.',
            };

            Log::error('Work clock transaction failed', [
                'action' => $action,
                'code' => $code,
                'exception_class' => $exception::class,
                'exception_code' => $exception->getCode(),
            ]);
            $this->alerts->report($request, $action, $code, $reason, exception: $exception);

            return response()->json([
                'code' => $code,
                'message' => $reason,
                'request_id' => $request->attributes->get('request_id'),
            ], $written ? 503 : 500);
        }

        if ($result instanceof JsonResponse) {
            if ($result->getStatusCode() === 409) {
                $payload = $result->getData(true);
                $this->alerts->report($request, $action, 'clock_conflict', $payload['message'], ($payload['work_session_id'] ?? null) ?: null);
            }

            return $result;
        }

        [$event, $workSession, $payload, $statusChanged, $recordedAt] = $result;
        $warnings = [];

        try {
            $job = $action === 'start'
                ? $this->startSms($workSession, $request->user(), $recordedAt)
                : $this->stopSms($workSession, $request->user(), $recordedAt);
            if (config('queue.default') === 'sync') {
                app()->terminating(function () use ($job, $request, $action, $workSession) {
                    try {
                        Bus::dispatch($job);
                    } catch (Throwable $exception) {
                        $this->clockWarning($request, $action, $workSession, 'sms_unavailable',
                            'Nie udało się obsłużyć powiadomienia SMS.', $exception);
                    }
                });
            } else {
                Bus::dispatch($job);
            }
        } catch (Throwable $exception) {
            $warnings[] = $this->clockWarning($request, $action, $workSession, 'sms_unavailable',
                'Nie udało się zaplanować powiadomienia SMS.', $exception);
        }

        if ($locationWarning = $this->saveClockLocation($event, $locationData)) {
            $warnings[] = $locationWarning;
        }

        try {
            if (in_array(config('broadcasting.default'), [null, '', 'null', 'log'], true)) {
                $warnings[] = $this->clockWarning($request, $action, $workSession, 'realtime_unavailable',
                    'Synchronizacja zegara na innych urządzeniach jest wyłączona (Reverb).');
            } else {
                event($statusChanged->dontBroadcastToCurrentUser());
            }
        } catch (Throwable $exception) {
            $warnings[] = $this->clockWarning($request, $action, $workSession, 'realtime_unavailable',
                'Synchronizacja zegara na innych urządzeniach jest chwilowo niedostępna (Reverb).', $exception);
        }

        return response()->json($payload + ['saved' => true, 'warnings' => $warnings]);
    }

    private function performStart(User $authenticatedUser): array|JsonResponse
    {
        $user = User::query()->lockForUpdate()->findOrFail($authenticatedUser->id);
        $now = Carbon::now();
        Carbon::setLocale('pl');

        $isLeave = Leave::where('user_id', $user->id)
            ->whereDate('start_date', '<=', $now)
            ->whereDate('end_date', '>=', $now)
            ->whereIn('status', ['zaakceptowane', 'zrealizowane'])
            ->exists();

        if ($isLeave) {
            return $this->clockConflict('Praca nie może zostać rozpoczęta ponieważ jest już wniosek', [
                'work_session_id' => '',
                'work_session_status' => '',
                'work_session_start_time' => '',
            ]);
        }

        $activeSessions = WorkSession::where('user_id', $user->id)
            ->where('status', 'W trakcie pracy')
            ->with('eventStart')
            ->orderByDesc(Event::select('time')->whereColumn('events.id', 'work_sessions.event_start_id'))
            ->lockForUpdate()
            ->get();
        foreach ($activeSessions as $activeSession) {
            if ($this->autoStop->closeIfExpired($activeSession, $now)) {
                continue;
            }

            return $this->clockConflict('Praca została już rozpoczęta', [
                'work_session_id' => (int) $activeSession->id,
                'work_session_status' => $activeSession->status,
                'work_session_start_time' => $activeSession->eventStart?->time,
            ]);
        }

        $event = $this->createClockEvent('start', $now, $user->id, $user->company_id, $user->id);
        $workSession = new WorkSession([
            'company_id' => $user->company_id,
            'user_id' => $user->id,
            'created_user_id' => $user->id,
            'event_start_id' => $event->id,
            'status' => 'W trakcie pracy',
            'time_in_work' => 0,
            'info' => 'Utworzono przez zegar',
        ]);
        if (!$workSession->save()) {
            throw new RuntimeException('Work clock start session was not saved');
        }

        return [$event, $workSession, [
            'message' => 'Praca rozpoczęta',
            'work_session_id' => (int) $workSession->id,
            'work_session_status' => $workSession->status,
            'work_session_start_time' => $now,
        ], new WorkSessionStatusChanged(
            userId: (int) $workSession->user_id,
            workSessionId: (int) $workSession->id,
            status: $workSession->status,
            startTime: $now->toIso8601String(),
        ), $now];
    }

    private function performStop(User $user): array|JsonResponse
    {
        Carbon::setLocale('pl');

        $workSession = WorkSession::query()
            ->where('user_id', $user->id)
            ->where('company_id', $user->company_id)
            ->where('status', 'W trakcie pracy')
            ->lockForUpdate()
            ->first();
        if (!$workSession) {
            return $this->clockConflict('Brak aktywnej sesji pracy');
        }

        $recordedAt = Carbon::now();
        if ($this->autoStop->closeIfExpired($workSession, $recordedAt)) {
            return response()->json([
                'message' => 'Zegar został automatycznie zatrzymany po ' . WorkClockAutoStop::HOURS . ' godzinach.',
                'work_session_id' => (int) $workSession->id,
                'work_session_status' => $workSession->status,
                'work_session_start_time' => $workSession->time_in_work,
                'saved' => true,
                'automatic' => true,
                'warnings' => [],
            ]);
        }

        $startEvent = Event::find($workSession->event_start_id);
        if (!$startEvent) {
            return $this->clockConflict('Brak rozpoczęcia pracy');
        }

        $startTime = Carbon::parse($startEvent->time);
        $endTime = $recordedAt;
        $timeInWork = $startTime->diff($endTime)->format('%H:%I:%S');

        $event = $this->createClockEvent('stop', $endTime, $workSession->user_id, $workSession->company_id, $workSession->created_user_id);
        if (!$workSession->update([
            'event_stop_id' => $event->id,
            'status' => 'Praca zakończona',
            'time_in_work' => $timeInWork,
        ])) {
            throw new RuntimeException('Work clock stop session was not saved');
        }

        $workSession->activities()->where('event', 'updated')->latest('id')->first()?->update([
            'log_name' => 'ignore',
        ]);

        return [$event, $workSession, [
            'message' => 'Praca zakończona',
            'work_session_id' => (int) $workSession->id,
            'work_session_status' => $workSession->status,
            'work_session_start_time' => $timeInWork,
        ], new WorkSessionStatusChanged(
            userId: (int) $workSession->user_id,
            workSessionId: (int) $workSession->id,
            status: $workSession->status,
            startTime: $startTime->toIso8601String(),
            endTime: $endTime->toIso8601String(),
        ), $recordedAt];
    }

    private function createClockEvent(string $action, Carbon $time, int $userId, ?int $companyId, ?int $creatorId): Event
    {
        $event = new Event([
            'time' => $time,
            'location_id' => null,
            'device' => '',
            'event_type' => $action,
            'user_id' => $userId,
            'company_id' => $companyId,
            'created_user_id' => $creatorId,
        ]);
        if (!$event->save()) {
            throw new RuntimeException('Work clock event was not saved');
        }

        return $event;
    }

    private function saveClockLocation(Event $event, array $data): ?array
    {
        if (!isset($data['lat'], $data['lon'])) {
            return ['code' => 'location_missing', 'message' => 'Nie udało się pobrać lokalizacji.'];
        }

        try {
            $location = DB::transaction(function () use ($event, $data) {
                $savedEvent = Event::query()->lockForUpdate()->findOrFail($event->id);
                $location = Location::create([
                    'name' => $data['name'] ?? '',
                    'latitude' => $data['lat'],
                    'longitude' => $data['lon'],
                ]);
                if (!$location->exists || !$savedEvent->update(['location_id' => $location->id])) {
                    throw new RuntimeException('Work clock location was not saved');
                }

                return $location;
            });
        } catch (Throwable $exception) {
            Log::warning('Work clock location persistence failed', ['exception_class' => $exception::class]);

            return ['code' => 'location_unsaved', 'message' => 'Nie udało się zapisać lokalizacji.'];
        }

        try {
            $response = Http::withUserAgent('WIBEST/1.0 (biuro@wibest.pl)')
                ->connectTimeout(1)
                ->timeout(2)
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $data['lat'],
                    'lon' => $data['lon'],
                    'zoom' => 18,
                    'addressdetails' => 1,
                ]);
            $name = $response->json('display_name');
            if ($response->successful() && is_string($name) && $name !== '') {
                $address = $response->json('address', []);
                if ($location->update([
                    'name' => $name,
                    'address' => implode(' ', array_filter([$address['road'] ?? null, $address['house_number'] ?? null])),
                    'city' => $address['city'] ?? $address['town'] ?? $address['village'] ?? $address['municipality'] ?? null,
                    'postal_code' => $address['postcode'] ?? null,
                    'country' => $address['country'] ?? null,
                ])) {
                    return null;
                }
            }

            Log::warning('Work clock address lookup failed', ['http_status' => $response->status()]);
        } catch (Throwable $exception) {
            Log::warning('Work clock address lookup failed', ['exception_class' => $exception::class]);
        }

        return ['code' => 'location_address_missing', 'message' => 'Zapisano współrzędne GPS. Nie udało się ustalić adresu.'];
    }

    private function startSms(WorkSession $workSession, User $user, Carbon $recordedAt): SendDelayed
    {
        $secondsInWork = $user->getToday($recordedAt)['worked_time_seconds'] ?? 0;
        $secondsPlanned = 0;
        if ($user->overtime && $user->working_hours_regular === 'stały planing') {
            $secondsPlanned = $user->working_hours_custom * 3600 + $user->overtime_threshold * 60;
        } elseif ($user->overtime && $user->working_hours_regular === 'zmienny planing') {
            $secondsPlanned = $this->plannedBlockSeconds($user, $recordedAt) + $user->overtime_threshold * 60;
        }
        $secondsRemaining = max(0, $secondsPlanned - $secondsInWork);
        $workedTime = gmdate('H:i:s', max(0, $secondsRemaining + $secondsInWork));
        $message = "Start nadgodzin\nDzisiejsza norma:\n$workedTime\n\n";
        if ($user->overtime_task) {
            $message .= "Uzupełnij zadanie\n\n";
        }
        $message .= 'wibest.pl/login';

        return (new SendDelayed($workSession->id, $message, 'RCP', 'Wiadomość o rozpoczęciu nadgodzin'))
            ->delay(now()->addSeconds($secondsRemaining));
    }

    private function stopSms(WorkSession $workSession, User $user, Carbon $recordedAt): SendNow
    {
        $status = $user->getToday($recordedAt);
        $secondsInWork = $status['worked_time_seconds'] ?? 0;
        $secondsPlanned = match ($user->working_hours_regular) {
            'stały planing' => $user->working_hours_custom * 3600,
            'zmienny planing' => $this->plannedBlockSeconds($user, $recordedAt),
            default => 0,
        };

        if ($secondsInWork < $secondsPlanned) {
            $workedTime = gmdate('H:i:s', $secondsPlanned - $secondsInWork);
            $message = "Koniec pracy\nBrak normy, pozostało:\n$workedTime\n\nwibest.pl/login";
            $description = 'Wiadomość o braku normy';
        } else {
            $message = "Koniec pracy\nDzisiejsza norma:\n{$status['worked_time']}\n\nwibest.pl/login";
            $description = 'Wiadomość o zakończeniu pracy';
        }

        return (new SendNow($workSession->id, $message, 'RCP', $description))->delay(now());
    }

    private function plannedBlockSeconds(User $user, Carbon $date): int
    {
        return (int) (WorkBlock::where('user_id', $user->id)
            ->whereDate('starts_at', $date)
            ->first()?->duration_seconds ?? 0);
    }

    private function clockWarning(Request $request, string $action, WorkSession $workSession, string $code, string $message, ?Throwable $exception = null): array
    {
        $this->alerts->report($request, $action, $code, $message, $workSession->id, $exception);

        return ['code' => $code, 'message' => $message];
    }

    private function clockConflict(string $message, array $payload = []): JsonResponse
    {
        return response()->json($payload + ['message' => $message, 'code' => 'clock_conflict'], 409);
    }

    public function reportClockIssue(Request $request): \Illuminate\Http\Response
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['start', 'stop'])],
            'code' => ['required', Rule::in(WorkClockAlerts::BROWSER_CODES)],
            'clock_request_id' => ['required', 'regex:/\A[a-f0-9]{32}\z/'],
        ]);
        $message = match ($data['code']) {
            'realtime_disconnected' => 'Przeglądarka nie ma połączenia z synchronizacją Reverb.',
            'slow_response' => 'Przeglądarka czeka ponad minutę na odpowiedź serwera.',
            'response_timeout' => 'Przeglądarka przekroczyła limit oczekiwania na odpowiedź po wysłaniu zapisu.',
            'network_error' => 'Przeglądarka utraciła połączenie podczas próby zapisu.',
            'unexpected_response' => 'Przeglądarka otrzymała nieoczekiwaną odpowiedź po wysłaniu zapisu.',
        };
        $this->alerts->report($request, $data['action'], $data['code'], $message, clockRequestId: $data['clock_request_id']);

        return response()->noContent();
    }
    // Funkcja do pobrania wszystkich sesji pracy użytkownika
    public function getWorkSession(Request $request)
    {
        $user_id = (int) $request->user()->id;
        $latestWorkSession = WorkSession::where('user_id', $user_id)
            ->where('status', 'W trakcie pracy')
            ->with('eventStart')
            ->orderByDesc(Event::select('time')->whereColumn('events.id', 'work_sessions.event_start_id'))
            ->first();

        // Brak aktywnej sesji — informujemy Fluttera wprost,
        // że praca została zakończona lub nie jest zarejestrowana.
        if (!$latestWorkSession) {
            return response()->json([
                'message' => 'Brak aktywnej sesji pracy',
                'work_session_id' => null,
                'work_session_status' => 'Brak aktywnej sesji pracy',
                'work_session_start_time' => null,
            ], 200);
        }

        // Obliczenie przepracowanego czasu
        $endTime = Carbon::now();
        $timeDifference = Carbon::parse($latestWorkSession->eventStart->time)->diffInSeconds($endTime);
        if ($latestWorkSession->event_stop_id == null) {
            return response()->json([
                'message' => 'W trakcie pracy',
                'work_session_id' => intval($latestWorkSession->id),
                'work_session_status' => $latestWorkSession->status,
                'work_session_start_time' => optional($latestWorkSession->eventStart)->time,
            ], 200);
        } else {
            return response()->json([
                'message' => 'Brak sesji pracy'
            ], 200);
        }
    }
}
