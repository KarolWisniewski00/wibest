@props(['leave', 'compact' => false])
@php
    $note = $leave->note ?? null;
    $holiday = $compact ? \App\Services\SaturdayHolidayLeave::holiday($leave->saturday_holiday_date ?? null) : null;
@endphp

@if(filled($note))
    <div {{ $attributes->class([
        'flex min-w-0 items-start gap-3 rounded-xl border border-pink-200 bg-pink-50 text-left text-gray-900 dark:border-pink-400/40 dark:bg-pink-950/40 dark:text-gray-100',
        'w-full px-3 py-2' => $compact,
        'p-4 sm:p-5' => !$compact,
    ]) }}>
        @unless($compact)
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-pink-200 text-pink-950 dark:bg-pink-400/25 dark:text-pink-100">
                <i class="fa-solid fa-note-sticky" aria-hidden="true"></i>
            </span>
        @endunless
        <div class="min-w-0">
            @if(!$compact)
                <h4 class="text-base font-bold text-pink-950 dark:text-pink-100">Notatka systemowa</h4>
                <p class="mt-1 whitespace-normal break-words text-base font-medium leading-snug">{{ $note }}</p>
            @elseif($holiday)
                <p class="whitespace-normal break-words text-sm font-normal leading-snug">
                    <time datetime="{{ $holiday->toDateString() }}" class="font-semibold tabular-nums">{{ $holiday->format('d.m.Y') }}</time>
                    <span aria-hidden="true"> · </span>
                    {{ \App\Services\PolishHoliday::name($holiday) }}
                </p>
            @else
                <p class="whitespace-normal break-words text-sm font-normal leading-snug">{{ $note }}</p>
            @endif
        </div>
    </div>
@endif
