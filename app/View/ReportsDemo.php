<?php

namespace App\View;

use App\Services\PolishHoliday;
use Carbon\Carbon;
use Carbon\CarbonImmutable;

class ReportsDemo
{
    public const DEFAULT_MONTH = '2026-10';

    public static function period(mixed $month): CarbonImmutable
    {
        if (!is_string($month) || !preg_match('/\A2026-(0[1-9]|1[0-2])\z/', $month)) {
            $month = self::DEFAULT_MONTH;
        }

        return CarbonImmutable::parse($month.'-01')->locale('pl');
    }

    public static function reports(CarbonImmutable $month): array
    {
        $dates = collect(range(0, 6))
            ->map(fn (int $offset) => $month->day(12)->addDays($offset))
            ->filter(fn (CarbonImmutable $date) => $date->isWeekday() && !PolishHoliday::name(Carbon::instance($date)))
            ->take(3)
            ->keyBy(fn (CarbonImmutable $date) => $date->format('d.m.y'));

        $staff = [
            ['Anna Kowalska', 'Kadrowa', 'użytkownik', '08:00', [480, $month->month % 2 ? 510 : 570, 0]],
            ['Tomasz Nowak', 'Kierownik zmiany', 'kierownik', '22:00', [480, 480, 450]],
        ];

        $users = collect($staff)->map(function (array $record, int $index) use ($dates) {
            [$name, $position, $role, $startTime, $minutes] = $record;
            $user = (object) [
                'id' => $index + 1,
                'name' => $name,
                'position' => $position,
                'role' => $role,
                'profile_photo_url' => 'https://ui-avatars.com/api/?'.http_build_query([
                    'name' => $name, 'color' => '7F9CF5', 'background' => 'EBF4FF',
                ]),
                'exists' => false,
                'overtime_task' => false,
                'working_hours_regular' => 'stały planing',
                'leave_times_by_type' => [],
                'dates' => [],
                'objs' => [],
            ];

            $work = array_sum($minutes);
            $leave = count(array_keys($minutes, 0, true)) * 480;
            $extra = array_sum(array_map(fn ($value) => max(0, $value - 480), $minutes));
            $under = array_sum(array_map(fn ($value) => $value > 0 ? max(0, 480 - $value) : 0, $minutes));
            $user->time_in_work_hms_planned = self::duration(count($minutes) * 480);
            $user->time_in_work_hms_total = self::duration($work + $leave);
            $user->time_in_work_hms = self::duration($work);
            $user->time_in_work_hms_extra = self::duration($extra);
            $user->time_in_work_hms_under = self::duration($under);
            $user->time_in_work_hms_leave = self::duration($leave);

            foreach ($dates->values() as $offset => $date) {
                $key = $date->format('d.m.y');
                $duration = $minutes[$offset];
                $start = $date->setTimeFromTimeString($startTime);
                $night = $startTime === '22:00';
                $user->dates[$key] = $duration ? 'work' : 'leave';
                $user->objs[$key] = $duration ? (object) [
                    'user' => $user,
                    'multi' => false,
                    'type' => $night ? 'night' : 'day',
                    'extra' => $duration > 480 ? 'extra' : null,
                    'under' => $duration < 480 ? 'under' : null,
                    'eventStart' => (object) ['time' => $start],
                    'eventStop' => (object) ['time' => $start->addMinutes($duration)],
                    'time_in_work' => sprintf('%02d:%02d:00', intdiv($duration, 60), $duration % 60),
                ] : (object) [
                    'type' => 'urlop wypoczynkowy',
                    'start_date' => $date,
                    'end_date' => $date,
                ];
            }

            return $user;
        });

        return [$dates, $users];
    }

    private static function duration(int $minutes): string
    {
        return sprintf('%02dh %02dmin', intdiv($minutes, 60), $minutes % 60);
    }
}
