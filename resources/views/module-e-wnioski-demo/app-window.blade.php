@php
    $start = \Carbon\Carbon::parse($demoLeave->start_date)->locale('pl');
    $end = \Carbon\Carbon::parse($demoLeave->end_date)->locale('pl');
    $previewAdmin = clone $demoLeave->manager;
    $previewAdmin->role = 'admin';
    $previewAdmin->position = 'Administrator';
@endphp
<article x-data="{ status: 'oczekujące' }" aria-labelledby="demo-review-title" class="system-font min-w-0">
    <div class="flex flex-col gap-5 rounded-2xl bg-white p-6 text-gray-900 dark:bg-gray-800 dark:text-gray-100 sm:p-8">
        <header class="flex flex-col items-start gap-5 lg:flex-row">
            <div class="flex min-w-0 flex-1 items-start gap-4">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-pink-200 to-rose-100 text-pink-700 text-2xl dark:from-pink-500/20 dark:to-rose-500/10 dark:text-pink-300" aria-hidden="true">{{ config('leavetypes.icons.' . $demoLeave->type, '📄') }}</div>
            <div class="min-w-0 flex-1">
                <p class="text-sm text-gray-500 dark:text-gray-400">E-wniosek nr {{ $demoLeave->id }}</p>
                <h3 id="demo-review-title" class="mt-1 break-words text-2xl font-semibold tracking-tight sm:text-3xl">{{ $demoLeave->type }}</h3>
                <dl class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                    <dt class="sr-only">Status</dt>
                    <dd role="status"><span class="text-xs font-semibold uppercase tracking-widest" :class="status === 'oczekujące' ? 'text-yellow-300' : (status === 'zaakceptowane' ? 'text-green-300' : 'text-red-300')" x-text="status">oczekujące</span></dd>
                </dl>
            </div>
            </div>
            <div class="w-full lg:ml-auto lg:w-auto lg:max-w-[45%]">
                <div class="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:justify-end [&>*]:w-full lg:[&>*]:w-auto [&_a]:justify-center [&_button]:justify-center">
                    <x-button-green type="button" class="min-h-11" x-on:click="status = 'zaakceptowane'"><i class="fa-solid fa-check mr-2" aria-hidden="true"></i>Akceptuj</x-button-green>
                    <x-button-red type="button" class="min-h-11" x-on:click="status = 'odrzucone'"><i class="fa-solid fa-xmark mr-2" aria-hidden="true"></i>Odrzuć</x-button-red>
                </div>
            </div>
        </header>
        <div class="grid gap-6 border-t border-gray-100 pt-5 sm:grid-cols-2 dark:border-gray-700">
            <x-team-user-identity :user="$demoLeave->user" :linked="false" profile-label="Pracownik" />
            <x-team-user-identity :user="$previewAdmin" :linked="false" profile-label="Przełożony" />
        </div>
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
            @foreach(['Dni kalendarzowe' => $demoLeave->days, 'Dni robocze' => $demoLeave->working_days, 'Dni wolne' => $demoLeave->non_working_days] as $label => $value)
                <div class="min-w-0 text-center"><dt class="break-words text-xs leading-tight text-gray-600 sm:text-sm dark:text-gray-400">{{ $label }}</dt><dd class="mt-1 text-2xl font-semibold tabular-nums {{ match($loop->index) { 0 => 'text-blue-300', 1 => 'text-orange-300', default => 'text-green-300' } }}">{{ $value ?? '—' }}</dd></div>
            @endforeach
        </dl>
    </section>


    </div>
</article>


