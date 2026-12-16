@props(['leave', 'review' => false])
@php
    $start = \Carbon\Carbon::parse($leave->start_date)->locale('pl');
    $end = \Carbon\Carbon::parse($leave->end_date)->locale('pl');
@endphp
<x-team-info-card class="text-left">
        <header class="flex flex-col items-start gap-5 lg:flex-row">
            <div class="flex min-w-0 flex-1 items-start gap-4">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-pink-200 to-rose-100 text-pink-700 text-2xl dark:from-pink-500/20 dark:to-rose-500/10 dark:text-pink-300" aria-hidden="true">{{ config('leavetypes.icons.' . $leave->type, '📄') }}</div>
            <div class="min-w-0 flex-1">
                <p class="text-sm text-gray-500 dark:text-gray-400">E-wniosek nr {{ $leave->id }}</p>
                <h3 class="mt-1 break-words text-2xl font-semibold tracking-tight sm:text-3xl">{{ $leave->type }}</h3>
                <dl class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                    <dt class="sr-only">Status</dt>
                    <dd><x-leave-status data-leave-modal-status>{{ $leave->status }}</x-leave-status></dd>
                </dl>
            </div>
            </div>
            <div class="w-full lg:ml-auto lg:w-auto lg:max-w-[45%]">
                <x-leave.details-actions :leave="$leave" :review="$review" />
            </div>
        </header>
        <div class="grid gap-6 border-t border-gray-100 pt-5 sm:grid-cols-2 dark:border-gray-700">
            <x-team-user-identity :user="$leave->user" :linked="false" profile-label="Pracownik" />
            <x-team-user-identity :user="$leave->manager" :linked="false" profile-label="Przełożony" />
        </div>
    <x-leave.system-note :leave="$leave" />
    <section class="space-y-6 border-t border-gray-100 pt-6 dark:border-gray-700">
        <div class="flex items-start gap-5">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gray-100 text-2xl dark:bg-gray-700" aria-hidden="true">📅</div>
            <div class="min-w-0">
                <p class="text-sm text-gray-500 dark:text-gray-400">Okres wniosku i liczba dni</p>
                <h3 class="mt-1 text-3xl font-semibold tracking-tight">Termin i wymiar</h3>
            </div>
        </div>
        <dl class="grid gap-5 sm:grid-cols-2">
            <div><dt class="text-sm text-gray-500 dark:text-gray-400">Od</dt><dd class="mt-1 text-xl font-semibold tabular-nums"><time datetime="{{ $start->format('Y-m-d') }}">{{ $start->format('d.m.Y') }}</time></dd><dd class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $start->translatedFormat('l') }}</dd></div>
            <div><dt class="text-sm text-gray-500 dark:text-gray-400">Do</dt><dd class="mt-1 text-xl font-semibold tabular-nums"><time datetime="{{ $end->format('Y-m-d') }}">{{ $end->format('d.m.Y') }}</time></dd><dd class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $end->translatedFormat('l') }}</dd></div>
        </dl>
        <dl class="grid grid-cols-3 gap-2 border-t border-gray-100 pt-5 sm:gap-4 dark:border-gray-700">
            @foreach(['Dni kalendarzowe' => $leave->days, 'Dni robocze' => $leave->working_days, 'Dni wolne' => $leave->non_working_days] as $label => $value)
                <div class="min-w-0 text-center"><dt class="break-words text-xs leading-tight text-gray-600 sm:text-sm dark:text-gray-400">{{ $label }}</dt><dd class="mt-1 text-2xl font-semibold tabular-nums {{ match($loop->index) { 0 => 'text-blue-700 dark:text-blue-300', 1 => 'text-orange-700 dark:text-orange-300', default => 'text-green-700 dark:text-green-300' } }}">{{ $value ?? '—' }}</dd></div>
            @endforeach
        </dl>
    </section>

    <section class="space-y-6 border-t border-gray-100 pt-6 dark:border-gray-700">
        <div class="flex items-start gap-5">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gray-100 text-2xl dark:bg-gray-700" aria-hidden="true">📅</div>
            <div class="min-w-0">
                <p class="text-sm text-gray-500 dark:text-gray-400">Zakres e-wniosku</p>
                <h3 class="mt-1 text-3xl font-semibold tracking-tight">Kalendarz</h3>
            </div>
        </div>
        <x-leave.range-calendar :leave="$leave" />
    </section>

    <section class="space-y-5 border-t border-gray-100 pt-6 dark:border-gray-700">
        <div class="flex items-start gap-5">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gray-100 text-2xl dark:bg-gray-700" aria-hidden="true">🕘</div>
            <div class="min-w-0">
                <p class="text-sm text-gray-500 dark:text-gray-400">Aktywność dotycząca wniosku</p>
                <h3 class="mt-1 text-3xl font-semibold tracking-tight">Historia zmian</h3>
            </div>
        </div>
        <x-leave.history :leave="$leave" />
    </section>
</x-team-info-card>
