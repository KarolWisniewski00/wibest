<?php

namespace App\View;

use App\Models\WorkBlock;
use Carbon\CarbonImmutable;

class PlanningDemo
{
    public static function week(): array
    {
        $month = request()->query('month', '2026-11');
        if (!is_string($month) || !preg_match('/^202[6-9]-(0[1-9]|1[0-2])$/', $month)) {
            $month = '2026-11';
        }
        $monday = CarbonImmutable::parse($month.'-16')->startOfWeek()->locale('pl');
        $days = collect(range(0, 6))->mapWithKeys(function (int $offset) use ($monday) {
            $date = $monday->addDays($offset);

            return [$date->format('d.m.y') => $date];
        });

        $schedules = [
            ['Anna Kowalska', 'użytkownik', null],
            ['Tomasz Nowak', 'użytkownik', ['07:00–15:00', '09:00–17:00', null, '07:00–15:00', '06:00–14:00', '08:00–12:00', null]],
            ['Michał Zieliński', 'użytkownik', ['10:00–18:00', '14:00–22:00', '14:00–22:00', null, '22:00–06:00', null, null]],
            ['Karolina Wójcik', 'kierownik', ['08:00–16:00', null, '07:00–15:00', '09:00–17:00', '08:00–16:00', null, null]],
        ];

        $users = collect($schedules)->map(function (array $schedule, int $index) use ($days) {
            [$name, $role, $shifts] = $schedule;
            if ($shifts !== null && $days->first()->format('Y-m') !== '2026-11') {
                $rotation = $days->first()->month % 5;
                $shifts = array_merge(array_slice($shifts, $rotation), array_slice($shifts, 0, $rotation));
            }
            $user = (object) [
                'id' => $index + 1,
                'name' => $name,
                'role' => $role,
                'profile_photo_url' => 'https://ui-avatars.com/api/?'.http_build_query([
                    'name' => $name, 'color' => '7F9CF5', 'background' => 'EBF4FF',
                ]),
                'position' => ['Kadrowa', 'Handlowiec', 'Pracownik produkcji', 'Kierownik zespołu'][$index],
                'exists' => false,
                'working_hours_regular' => $shifts === null ? 'stały planing' : 'zmienny planing',
                'working_hours_custom' => $shifts === null ? 8 : null,
                'working_hours_from' => '07:00',
                'working_hours_to' => '15:00',
                'working_hours_start_day' => 'poniedziałek',
                'working_hours_stop_day' => 'piątek',
                'dates' => [],
                'objs' => [],
            ];

            foreach ($days->values() as $offset => $date) {
                $key = $date->format('d.m.y');
                $user->dates[$key] = $shifts === null && $date->isWeekday() ? 'static' : null;

                if ($shift = $shifts[$offset] ?? null) {
                    [$from, $to] = explode('–', $shift);
                    $start = $date->setTimeFromTimeString($from);
                    $end = $date->setTimeFromTimeString($to);
                    $night = $end->lt($start);
                    $end = $night ? $end->addDay() : $end;

                    $user->dates[$key] = 'work';
                    $user->objs[$key] = (new WorkBlock)
                        ->setDateFormat('Y-m-d H:i:s')
                        ->fill([
                            'starts_at' => $start,
                            'ends_at' => $end,
                            'type' => $night ? 'night' : 'day',
                            'duration_seconds' => $start->diffInSeconds($end),
                        ]);
                }
            }

            return $user;
        });

        return [$days, $users];
    }
}
