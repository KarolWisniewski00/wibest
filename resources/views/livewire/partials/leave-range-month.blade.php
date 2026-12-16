<div class="mb-4 flex items-center justify-between gap-3">
    <h3 class="text-lg font-semibold capitalize tracking-tight">{{ $monthName }}</h3>
    @unless($fixedMonth)
    <div class="flex items-center gap-1">
        <button type="button" wire:click="goToPreviousMonth" wire:loading.attr="disabled" wire:target="goToPreviousMonth,goToNextMonth" aria-label="Poprzedni miesiąc" class="flex h-11 w-11 items-center justify-center rounded-xl text-gray-600 hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-300 disabled:opacity-40 dark:text-gray-300 dark:hover:bg-gray-700"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
        <button type="button" wire:click="goToNextMonth" wire:loading.attr="disabled" wire:target="goToPreviousMonth,goToNextMonth" aria-label="Następny miesiąc" class="flex h-11 w-11 items-center justify-center rounded-xl text-gray-600 hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-300 disabled:opacity-40 dark:text-gray-300 dark:hover:bg-gray-700"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    </div>
    @endunless
</div>
<div class="grid grid-cols-7 gap-1 sm:gap-1.5">
    @foreach(['Pon', 'Wt', 'Śr', 'Czw', 'Pt', 'Sob', 'Ndz'] as $name)
        <div class="py-2 text-center text-xs font-medium text-gray-500 dark:text-gray-400">{{ $name }}</div>
    @endforeach
    @foreach($weeks as $week)
        @foreach($week as $day)
            @php
                $date = $day['date']->format('Y-m-d');
                $otherMonth = !$day['date']->isSameMonth($currentMonth);
                $rcpTaken = $work_session ? (!$workSessionId && $day['rcp'] && !$day['rcp']->night) : $day['rcp'];
                $taken = (bool) ($day['leave'] || $rcpTaken || $day['isHoliday'] || $day['work_block'] === 'work');
                $status = $day['rcp'] ? 'RCP' : ($day['leave'] ? config('leavetypes.shortType.'.$day['leave'], 'WN') : ($day['work_block'] ? 'ZMI' : ($day['multi'] ? 'ŚUW' : null)));
                $icon = $day['rcp'] ? ($day['rcp']->night ? '🌙' : '⏱️') : ($day['leave'] ? config('leavetypes.icons.'.$day['leave'], '📄') : ($day['work_block'] ? ($day['work_block'] === 'night' ? '🌙' : '🌀') : ($day['multi'] ? '🎌' : null)));
                $rcpTone = match ($day['rcp']?->calendar_category) {
                    'under' => 'bg-green-300/20 text-green-800 dark:text-green-300',
                    'normal' => 'bg-green-300 text-green-900',
                    'overtime' => 'bg-indigo-300 text-indigo-950',
                    default => 'bg-yellow-300 text-gray-900',
                };
                $rcpLabel = match ($day['rcp']?->calendar_category) {
                    'under' => 'Brak normy', 'normal' => 'Norma', 'overtime' => 'Nadgodziny', default => 'Sesja RCP',
                };
            @endphp
            <button type="button" wire:key="day-{{ $date }}" x-on:click="pick(@js($date))" x-bind:class="dayClass(@js($date), @js($taken))"
                x-bind:aria-pressed="@js($date) === start || @js($date) === end || inRange(@js($date))"
                @disabled($taken || $otherMonth)
                aria-label="{{ $day['date']->format('d.m.Y') }}{{ $taken ? ', dzień zajęty: '.($day['leave'] ?: ($day['work_block'] ? 'grafik pracy' : 'RCP')) : '' }}{{ $day['multi'] ? ', święto ustawowo wolne' : '' }}"
                title="{{ $day['date']->format('d.m.Y') }}{{ $day['leave'] ? ' · '.$day['leave'] : '' }}{{ $day['multi'] ? ' · Święto ustawowo wolne' : '' }}"
                @if($day['date']->isToday()) aria-current="date" @endif
                class="leave-pick-day {{ $otherMonth ? 'leave-pick-outside' : '' }} {{ $day['date']->isToday() ? 'leave-pick-today' : '' }}">
                <span class="text-base font-semibold tabular-nums">{{ $day['date']->day }}</span>
                @if($status)
                    <span class="mt-1 text-base leading-none" aria-hidden="true">{{ $icon }}</span>
                    <span title="{{ $day['rcp'] ? $rcpLabel : $status }}" class="mt-1 rounded-full px-1 md:px-2 py-0.5 text-[10px] font-semibold {{ $day['rcp'] ? $rcpTone : ($day['leave'] ? 'bg-pink-300 text-gray-900' : ($day['work_block'] ? 'bg-violet-300 text-gray-900' : 'bg-rose-300 text-gray-900')) }}">{{ $status }}</span>
                @else
                    <span class="mt-2 text-[10px] font-semibold" x-text="@js($date) === start && @js($date) === end ? @js($fixedMonth ? 'Wybrano' : 'OD · DO') : (@js($date) === start ? 'OD' : (@js($date) === end ? 'DO' : ''))"></span>
                @endif
            </button>
        @endforeach
    @endforeach
</div>
