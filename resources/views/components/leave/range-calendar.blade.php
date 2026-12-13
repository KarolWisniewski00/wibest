@props(['leave'])
@php
    $from = \Carbon\CarbonImmutable::parse($leave->start_date)->startOfDay();
    $to = \Carbon\CarbonImmutable::parse($leave->end_date)->startOfDay();
    $month = $from->startOfMonth();
    $gridStart = $month->startOfWeek();
    $calendarDays = app(\App\Services\LeaveCalendar::class)->days($leave);
@endphp
<div data-leave-calendar data-days="{{ json_encode($calendarDays, JSON_UNESCAPED_UNICODE) }}" data-start="{{ $from->format('Y-m-d') }}" data-end="{{ $to->format('Y-m-d') }}" class="min-w-0">
    <div class="mb-3 flex items-center justify-between gap-2">
        <button type="button" data-calendar-step="-1" aria-label="Poprzedni miesiąc" disabled class="flex h-11 w-11 items-center justify-center rounded-xl text-gray-700 hover:bg-gray-100 disabled:opacity-30 disabled:cursor-default dark:text-gray-200 dark:hover:bg-gray-700 focus-visible:ring-2 focus-visible:ring-pink-400"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
        <p data-calendar-title aria-live="polite" class="text-center text-base font-semibold">{{ ucfirst($month->locale('pl')->translatedFormat('F Y')) }}</p>
        <button type="button" data-calendar-step="1" aria-label="Następny miesiąc" @disabled($month->isSameMonth($to)) class="flex h-11 w-11 items-center justify-center rounded-xl text-gray-700 hover:bg-gray-100 disabled:opacity-30 disabled:cursor-default dark:text-gray-200 dark:hover:bg-gray-700 focus-visible:ring-2 focus-visible:ring-pink-400"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    </div>
    <table class="leave-range-calendar w-full table-fixed border-separate border-spacing-x-0 border-spacing-y-1 text-center text-sm" aria-label="Zakres e-wniosku">
        <thead><tr>@foreach(['Pon', 'Wt', 'Śr', 'Czw', 'Pt', 'Sob', 'Ndz'] as $day)<th scope="col" class="py-2 font-medium text-gray-500 dark:text-gray-400">{{ $day }}</th>@endforeach</tr></thead>
        <tbody data-calendar-days>
            @for($week = 0; $week < 6; $week++)
                <tr>
                    @for($weekday = 0; $weekday < 7; $weekday++)
                        @php
                            $day = $gridStart->addDays($week * 7 + $weekday);
                            $inside = $day->betweenIncluded($from, $to);
                            $info = $calendarDays[$day->format('Y-m-d')];
                            $left = $inside && ($weekday === 0 || $day->equalTo($from));
                            $right = $inside && ($weekday === 6 || $day->equalTo($to));
                        @endphp
                        <td class="h-10 p-0 {{ $inside ? 'leave-range-day' : '' }} {{ $info['holiday'] ? 'leave-calendar-holiday' : '' }} {{ $info['working'] === true ? 'leave-range-work' : ($info['working'] === false ? 'leave-range-free' : '') }} {{ $left ? 'leave-range-left' : '' }} {{ $right ? 'leave-range-right' : '' }} {{ !$day->isSameMonth($month) ? 'leave-range-outside' : '' }}">
                            <time datetime="{{ $day->format('Y-m-d') }}" aria-label="{{ $day->format('d.m.Y') }}{{ $inside ? ', w zakresie wniosku' : '' }}{{ $info['holiday'] ? ', '.$info['holiday'] : '' }}" title="{{ $info['holiday'] }}">{{ $day->day }}</time>
                        </td>
                    @endfor
                </tr>
            @endfor
        </tbody>
    </table>
    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-gray-500 dark:text-gray-400">
        <span class="flex items-center gap-2"><span class="leave-work-swatch h-3 w-3 rounded" aria-hidden="true"></span>Dni robocze</span>
        <span class="flex items-center gap-2"><span class="leave-free-swatch h-3 w-3 rounded" aria-hidden="true"></span>Dni wolne</span>
        <span class="flex items-center gap-2"><span class="leave-holiday-swatch h-3 w-3 rounded" aria-hidden="true"></span>Święto ustawowo wolne</span>
    </div>
    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Zakres e-wniosku · {{ $from->format('d.m.Y') }} – {{ $to->format('d.m.Y') }}</p>
    <ul data-calendar-holidays class="mt-3 space-y-1 text-sm font-medium text-rose-700 dark:text-rose-300">
        @foreach($calendarDays as $date => $info)
            @if($info['holiday'] && $date >= $gridStart->format('Y-m-d') && $date <= $gridStart->addDays(41)->format('Y-m-d'))
                <li>{{ \Carbon\Carbon::parse($date)->format('d.m') }} · {{ $info['holiday'] }}</li>
            @endif
        @endforeach
    </ul>
</div>
