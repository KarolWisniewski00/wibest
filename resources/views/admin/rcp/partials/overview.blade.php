<header class="w-full space-y-7">
    <div data-rcp-preview-section="status" class="flex flex-col items-start gap-5 lg:flex-row">
        <div class="flex min-w-0 flex-1 items-start gap-5">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-green-200 to-emerald-100 text-2xl dark:from-green-500/20 dark:to-emerald-500/10" aria-hidden="true">{{ $night ? '🌙' : '⏱️' }}</div>
            <div class="min-w-0">
                <p class="text-sm text-gray-500 dark:text-gray-400">Sesja RCP nr {{ $work_session->id }}</p>
                <h1 class="sr-only">Czas pracy</h1>
                @include('admin.rcp.partials.duration')
                <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                    <x-RCP.work-session-status :work_session="$work_session" />
                    @if($category)<span class="rounded-full px-3 py-1 font-semibold {{ $tone }}">{{ $category }}</span>@endif
                    @if($night)<span class="text-gray-500 dark:text-gray-400">Zmiana przez północ</span>@endif
                </div>
            </div>
        </div>
        <div class="w-full lg:ml-auto lg:w-auto lg:max-w-[45%]">@include('admin.rcp.partials.actions')</div>
    </div>

    <div data-rcp-preview-section="times" class="w-full space-y-6">
        <div class="grid items-start gap-6 lg:grid-cols-2">
            <x-team-user-identity :user="$employee" :linked="false" profile-label="Pracownik" />
            @if($category)
                <div class="space-y-3">
                    <dl class="grid gap-5 sm:grid-cols-2">
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Norma dnia</dt><dd class="mt-1 text-xl font-semibold tabular-nums">{{ $details['planned'] > 0 ? $duration($details['planned']) : 'Nieokreślona' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Bilans dnia</dt><dd class="mt-1 text-xl font-semibold tabular-nums {{ $difference > 0 ? 'text-indigo-700 dark:text-indigo-300' : 'text-green-800 dark:text-green-300' }}">{{ $difference > 0 ? '+' : ($difference < 0 ? '−' : '') }}{{ $duration($difference) }}</dd></div>
                    </dl>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Norma i bilans obejmują wszystkie sesje pracownika w tym dniu.</p>
                </div>
            @endif
        </div>
        <div class="grid gap-6 border-t border-gray-100 pt-6 lg:grid-cols-2 dark:border-gray-700">
            <x-RCP.event-preview :event="$work_session->eventStart" label="START" :flat="true" />
            <x-RCP.event-preview :event="$work_session->eventStop" label="STOP" :flat="true" />
        </div>
    </div>
    @include('admin.rcp.partials.time-tools')
</header>
