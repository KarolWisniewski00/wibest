@php
    $block = reset($users[1]->objs);
    $start = $block->starts_at->copy()->addMinutes(4);
    $stop = $block->ends_at->copy()->addMinutes(12);
    $worked = $start->diffInSeconds($stop);
    $difference = $worked - $block->duration_seconds;
    $duration = [\App\Services\Objects\ObjectWorkReport::class, 'duration'];
@endphp

<x-team-info-card class="planning-app planning-shadow border border-gray-200 dark:border-gray-700">
    <div class="flex min-w-0 items-start gap-5">
        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-green-200 to-emerald-100 text-2xl dark:from-green-500/20 dark:to-emerald-500/10" aria-hidden="true">⏱️</div>
        <div class="min-w-0">
            <p class="text-sm text-gray-500 dark:text-gray-400">Sesja RCP · {{ $start->format('d.m.Y') }}</p>
            <p class="mt-1 text-3xl font-semibold tabular-nums tracking-tight">{{ $duration($worked) }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                <x-RCP.work-session-status :work_session="(object) ['status' => 'Praca zakończona']" />
                <span class="rounded-full bg-indigo-300 px-3 py-1 font-semibold text-indigo-950">Czas ponad plan</span>
            </div>
        </div>
    </div>
    <div class="grid items-start gap-6 lg:grid-cols-2">
        <x-team-user-identity :user="$users[1]" :linked="false" profile-label="Pracownik" />
        <div class="space-y-3">
            <dl class="grid gap-5 sm:grid-cols-2">
                <div><dt class="text-sm text-gray-500 dark:text-gray-400">Norma dnia</dt><dd class="mt-1 text-xl font-semibold tabular-nums">{{ $duration($block->duration_seconds) }}</dd></div>
                <div><dt class="text-sm text-gray-500 dark:text-gray-400">Bilans dnia</dt><dd class="mt-1 text-xl font-semibold tabular-nums text-indigo-700 dark:text-indigo-300">+{{ $duration($difference) }}</dd></div>
            </dl>
            <p class="text-sm text-gray-500 dark:text-gray-400">Norma i bilans obejmują wszystkie sesje pracownika w tym dniu.</p>
        </div>
    </div>
</x-team-info-card>
