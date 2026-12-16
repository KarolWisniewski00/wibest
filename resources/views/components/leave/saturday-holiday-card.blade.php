@props(['holiday' => null, 'form' => false])
@php
    $holiday ??= \App\Services\SaturdayHolidayLeave::next();
    $open = \App\Services\SaturdayHolidayLeave::isOpen($holiday);
    $opensOn = $holiday->copy()->startOfMonth();
    $closesOn = $holiday->copy()->endOfMonth();
    $upcoming = today()->lt($opensOn);
    $user = auth()->user();
    $requestStatus = !$form && $open && $user?->company_id
        ? \App\Services\SaturdayHolidayLeave::requestStatus($user, $holiday)
        : null;
@endphp

@if($form || today()->betweenIncluded($opensOn->copy()->subWeek(), $closesOn))
<section aria-label="Wolne za święto w sobotę" {{ $attributes->class('rounded-2xl border border-pink-200 bg-pink-50 p-4 text-gray-900 sm:p-5 dark:border-pink-400/40 dark:bg-pink-950/40 dark:text-white') }}>
    <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-center xl:gap-6">
        <div class="flex min-w-0 items-center gap-3 sm:gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-pink-200 text-2xl dark:bg-pink-400/25" aria-hidden="true">
                {{ config('leavetypes.icons.' . \App\Services\SaturdayHolidayLeave::TYPE) }}
            </span>
            <div class="min-w-0">
                <h2 class="text-lg font-bold leading-tight tracking-tight sm:text-xl">Wolne za święto w sobotę</h2>
                <p class="mt-1 text-sm leading-snug text-gray-700 dark:text-gray-200">
                    {{ \App\Services\PolishHoliday::name($holiday) }}
                    <time datetime="{{ $holiday->toDateString() }}" class="whitespace-nowrap font-semibold tabular-nums">{{ $holiday->format('d.m.Y') }}</time>
                </p>
            </div>
        </div>
        <dl class="grid gap-x-5 gap-y-3 rounded-xl bg-white px-4 py-3 sm:grid-cols-2 dark:bg-gray-900/70">
            <div>
                <dt class="text-sm leading-snug text-gray-700 dark:text-gray-200">{{ $upcoming ? 'Najbliższy okres rozliczeniowy' : 'Miesiąc rozliczeniowy' }}</dt>
                <dd class="mt-1 font-bold capitalize">{{ $holiday->locale('pl')->translatedFormat('F Y') }}</dd>
            </div>
            <div>
                <dt class="text-sm leading-snug text-gray-700 dark:text-gray-200">{{ $upcoming ? 'Wniosek dostępny od' : 'Termin odbioru do' }}</dt>
                <dd class="mt-1 font-bold tabular-nums">
                    <time datetime="{{ ($upcoming ? $opensOn : $closesOn)->toDateString() }}">{{ ($upcoming ? $opensOn : $closesOn)->format('d.m.Y') }}</time>
                </dd>
            </div>
        </dl>
        @if(!$open)
            <p class="inline-flex items-center gap-2 text-sm font-semibold text-gray-800 dark:text-gray-100">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                {{ $upcoming ? 'Wniosek zablokowany' : 'Okres rozliczeniowy zakończony' }}
            </p>
        @elseif($requestStatus)
            @php
                [$statusLabel, $statusColor] = match ($requestStatus) {
                    'zaakceptowane' => ['Zaakceptowany', 'text-green-300'],
                    'zrealizowane' => ['Zrealizowany', 'text-green-300'],
                    'odblokowane' => ['Odblokowany', 'text-yellow-300'],
                    default => ['Oczekujący', 'text-yellow-300'],
                };
            @endphp
            <div>
                <p class="text-xs font-semibold {{ $statusColor }} uppercase tracking-widest transition ease-in-out duration-150 whitespace-normal mt-1">{{ $statusLabel }}</p>
                <p class="text-xs font-semibold text-green-300 uppercase tracking-widest transition ease-in-out duration-150 whitespace-normal mt-1">
                    <i class="fa-solid fa-check mr-1" aria-hidden="true"></i> Wniosek już złożony
                </p>
            </div>
        @elseif(!$form)
            <a href="{{ route('leave.single.create', ['saturday_holiday' => $holiday->toDateString()]) }}"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-pink-300 px-4 py-2 text-sm font-bold text-gray-950 transition-colors hover:bg-pink-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-pink-600 dark:focus-visible:outline-pink-300">
                Wybierz dzień wolny <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        @endif
    </div>
</section>
@endif
