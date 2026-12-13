<?php

namespace App\Services;

use App\Models\Leave;
use App\Models\WorkBlock;
use Carbon\Carbon;

class LeaveCalendar
{
    private array $cache = [];

    public function days(Leave $leave): array
    {
        $key = $leave->id.'|'.$leave->user_id.'|'.$leave->start_date.'|'.$leave->end_date;
        if (isset($this->cache[$key])) return $this->cache[$key];
        $from = Carbon::parse($leave->start_date)->startOfMonth()->startOfWeek();
        $to = Carbon::parse($leave->end_date)->startOfMonth()->startOfWeek()->addDays(41);
        $user = $leave->user;
        $variable = $user->working_hours_regular === 'zmienny planing';
        $blocks = $variable && $user->exists ? WorkBlock::where('company_id', $leave->company_id)
            ->where('user_id', $user->id)->whereBetween('starts_at', [$from, $to->copy()->endOfDay()])
            ->whereIn('type', ['work', 'night'])->get()->groupBy(fn ($block) => $block->starts_at->toDateString()) : collect();
        $weekdays = ['poniedziałek' => 1, 'wtorek' => 2, 'środa' => 3, 'czwartek' => 4, 'piątek' => 5, 'sobota' => 6, 'niedziela' => 7];
        $first = $weekdays[$user->working_hours_start_day] ?? null;
        $last = $weekdays[$user->working_hours_stop_day] ?? null;
        $fields = [1 => 'working_mon', 2 => 'working_tue', 3 => 'working_wed', 4 => 'working_thu', 5 => 'working_fri', 6 => 'working_sat', 7 => 'working_sun'];
        $hasFlags = collect($fields)->contains(fn ($field) => $user->$field !== null);
        $days = [];
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $iso = $date->toDateString();
            $holiday = PolishHoliday::name($date);
            $weekday = $date->dayOfWeekIso;
            $working = null;
            if ($holiday) $working = false;
            elseif ($variable) $working = $blocks->has($iso);
            elseif ($first && $last) $working = $first <= $last ? $weekday >= $first && $weekday <= $last : $weekday >= $first || $weekday <= $last;
            elseif ($hasFlags) $working = (bool) $user->{$fields[$weekday]};
            $days[$iso] = ['holiday' => $holiday, 'working' => $working];
        }
        return $this->cache[$key] = $days;
    }
}
