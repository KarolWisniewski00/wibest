<?php

namespace App\Jobs;

use App\Livewire\CalendarView;
use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\WorkSession;
use App\Repositories\WorkSessionRepository;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use App\Services\Rcp\RcpChanges;
use Illuminate\Support\Facades\DB;

class BulkWorkSessionCreator implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $data;
    protected User $user;
    protected string $reportKey;

    public function __construct(array $data, User $user, string $reportKey)
    {
        $this->data = $data;
        $this->user = $user;
        $this->reportKey = $reportKey; // Klucz do zapisu postępu/raportu
    }

    public function handle(): void
    {
        app(RcpChanges::class)->batch(fn () => $this->createSessions());
    }

    private function createSessions(): void
    {
        $successful = 0;
        $failed = [];
        $dateRange = CarbonPeriod::create($this->data['start_date'], $this->data['end_date']);

        foreach (array_unique($this->data['user_ids']) as $userId) {
            foreach ($dateRange as $date) {
                try {
                    $reason = DB::transaction(fn () => $this->createForDay((int) $userId, $date), 3);
                } catch (\Exception $exception) {
                    $reason = 'Błąd zapisu: '.$exception->getMessage();
                }
                if ($reason === null) {
                    $successful++;
                } else {
                    $failed[] = ['user_id' => $userId, 'date' => $date->toDateString(), 'reason' => $reason];
                }
            }
        }

        // 3. Zapisanie raportu w pamięci podręcznej (Cache)
        $report = [
            'total_attempts' => $successful + count($failed),
            'successful' => $successful,
            'failed_count' => count($failed),
            'failed_details' => $failed,
            'user_id' => $this->user->id,
        ];

        // Zapisz raport na krótki czas (np. 1 godzina)
        try {
            \Illuminate\Support\Facades\Cache::put($this->reportKey, $report, now()->addHour());
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    private function createForDay(int $userId, Carbon $date): ?string
    {
        $companyId = $this->user->company_id;
        $currentUserId = $this->user->id;
        $user = User::query()->where('company_id', $companyId)
            ->when($this->user->role === 'menedżer', fn ($query) => $query->where('supervisor_id', $this->user->supervisor_id))
            ->lockForUpdate()->find($userId);
        if (!$user || !$companyId || !RcpChanges::manages($this->user)) {
            return 'Brak dostępu do pracownika.';
        }
        $currentDate = $date->toDateString();
        $startDateTime = Carbon::parse($currentDate.' '.$this->data['start_time']);
        $endTime = $this->data['end_time'];
        $night = $this->data['night'];
        $calendar = new CalendarView();
        $workSessionRepository = new WorkSessionRepository();

        $dayOfWeek = $date->format('N');
        if (!in_array($dayOfWeek, $this->data['weekdays'])) {
            return 'Nie wybrano tego dnia w formularzu.';
        }
        if ($this->data['holiday'] == true) {
            $holidays = $calendar->getPublicHolidays($date->year);

            // Sprawdzenie czy to Nowy Rok lub Trzech Króli
            if ($date->month == 1 && $date->day == 1) {
                $isHoliday = true; // Nowy Rok
            } elseif ($date->month == 1 && $date->day == 6) {
                $isHoliday = true; // Trzech Króli
            } else {
                $isHoliday = $holidays->contains($date->format('Y-m-d'));
            }
        } else {
            $isHoliday = false;
        }
        if ($isHoliday) {
            return 'Święto ustawowo wolne.';
        }
        $leave = $workSessionRepository->hasLeave($user->id, $date->format('d.m.y'));
        if ($leave) {
            return 'Wniosek.';
        }

        // 🌙 Sprawdzenie czy to jest "nocna zmiana" (night = true)
        if ($night) {
            // Jeśli to jest nocna zmiana, to data końcowa to następny dzień.
            // Łączymy datę + end_time i dodajemy jeden dzień
            $endDateForNight = $date->copy()->addDay()->format('Y-m-d');
            $endDateTime = Carbon::parse($endDateForNight . ' ' . $endTime);
            if ($this->data['holiday'] == true) {
                $holidays = $calendar->getPublicHolidays($endDateTime->year);

                // Sprawdzenie czy to Nowy Rok lub Trzech Króli
                if ($endDateTime->month == 1 && $endDateTime->day == 1) {
                    $isHoliday = true; // Nowy Rok
                } elseif ($endDateTime->month == 1 && $endDateTime->day == 6) {
                    $isHoliday = true; // Trzech Króli
                } else {
                    $isHoliday = $holidays->contains($endDateTime->format('Y-m-d'));
                }
            } else {
                $isHoliday = false;
            }
            if ($isHoliday) {
                return 'Święto ustawowo wolne następnego dnia.';
            }
            $leave = $workSessionRepository->hasLeave($user->id, $endDateTime->format('d.m.y'));
            if ($leave) {
                return 'Wniosek następnego dnia.';
            }
            $rcp = $workSessionRepository->getFirstRcp($userId, $date->format('d.m.y'));
            if ($rcp && $rcp->time_in_work != 0) {
                $event_start_obj = Event::where('id', $rcp->event_start_id)->first();
                $event_stop_obj = Event::where('id', $rcp->event_stop_id)->first();
                $startDateEvent = Carbon::parse($event_start_obj->time);
                $stopDateEvent = Carbon::parse($event_stop_obj->time);
                // Sprawdza, czy stopDateEvent ma inną datę niż startDateEvent
                if (!$stopDateEvent->isSameDay($startDateEvent)) {
                    $rcp->night = true; // Praca przeszła przez północ
                } else {
                    $rcp->night = false; // Praca zakończyła się w tym samym dniu
                }
            }
            $rcp_end = $workSessionRepository->getFirstRcp($userId, $date->format('d.m.y'));
            if ($rcp_end && $rcp_end->time_in_work != 0) {
                $event_start_obj_end = Event::where('id', $rcp_end->event_start_id)->first();
                $event_stop_obj_end = Event::where('id', $rcp_end->event_stop_id)->first();
                $startDateEventEnd = Carbon::parse($event_start_obj->time);
                $stopDateEventEnd = Carbon::parse($event_stop_obj->time);
                // Sprawdza, czy stopDateEvent ma inną datę niż startDateEvent
                if (!$stopDateEvent->isSameDay($startDateEvent)) {
                    $rcp_end->night = true; // Praca przeszła przez północ
                } else {
                    $rcp_end->night = false; // Praca zakończyła się w tym samym dniu
                }
            }
            if ($rcp) {
                if ($rcp->night == false) {
                    return 'RCP.';
                }
                if ($rcp->night == true) {
                    $ends_at = $stopDateEvent;
                    $isSameDay = $ends_at->isSameDay($currentDate);
                    if (!$isSameDay) {
                        return 'RCP.';
                    }
                }
            }
            if ($rcp_end) {
                if ($rcp_end->night == false) {
                    return 'RCP następnego dnia.';
                }
            }
        } else {
            // Jeśli to nie jest nocna zmiana, to data końcowa to ten sam dzień.
            $rcp = $workSessionRepository->getFirstRcp($userId, $date->format('d.m.y'));
            if ($rcp && $rcp->time_in_work != 0) {
                $event_start_obj = Event::where('id', $rcp->event_start_id)->first();
                $event_stop_obj = Event::where('id', $rcp->event_stop_id)->first();
                $startDateEvent = Carbon::parse($event_start_obj->time);
                $stopDateEvent = Carbon::parse($event_stop_obj->time);
                // Sprawdza, czy stopDateEvent ma inną datę niż startDateEvent
                if (!$stopDateEvent->isSameDay($startDateEvent)) {
                    $rcp->night = true; // Praca przeszła przez północ
                } else {
                    $rcp->night = false; // Praca zakończyła się w tym samym dniu
                }
            }

            $endDateTime = Carbon::parse($currentDate . ' ' . $endTime);
            if ($rcp) {
                return 'RCP.';
            }
        }

        $eventStart = Event::create([
            'time' => $startDateTime,
            'location' => '',
            'device' => '',
            'event_type' => 'start',
            'user_id' => $userId,
            'company_id' => $companyId,
            'created_user_id' => $currentUserId,
        ]);

        $eventStop = Event::create([
            'time' => $endDateTime,
            'location' => '',
            'device' => '',
            'event_type' => 'stop',
            'user_id' => $userId,
            'company_id' => $companyId,
            'created_user_id' => $currentUserId,
        ]);

        $timeInWork = $startDateTime
            ->diff($endDateTime)
            ->format('%H:%I:%S');

        // 2. Dodawanie planowania
        WorkSession::create([
            'user_id' => $userId,
            'company_id' => $companyId,
            'created_user_id' => $currentUserId,
            'event_start_id' => $eventStart->id,
            'event_stop_id' => $eventStop->id,
            'status' => 'Praca zakończona',
            'time_in_work' => $timeInWork,
            'info' => 'Utworzono masowo',
        ]);

        return null;
    }

}
