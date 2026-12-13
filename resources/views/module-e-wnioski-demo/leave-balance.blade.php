<section class="system-font group relative h-full overflow-hidden rounded-lg bg-gray-100 p-5 text-gray-900 shadow-none transition-colors duration-300 ease-out dark:bg-gray-700 dark:text-gray-100 sm:p-6 motion-reduce:transition-none" aria-label="Podsumowanie urlopu wypoczynkowego">
    <div class="flex items-start justify-between gap-4">
        <div class="flex min-w-0 items-start gap-5">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-pink-200 to-rose-100 text-2xl text-pink-700 dark:from-pink-500/20 dark:to-rose-500/10 dark:text-pink-300" aria-hidden="true">{{ config('leavetypes.icons.urlop wypoczynkowy') }}</div>
            <div class="min-w-0"><div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-300">Twój urlop</div><h2 class="mt-1 text-2xl font-semibold tracking-tight text-gray-900 dark:text-white sm:text-3xl">Urlop wypoczynkowy</h2></div>
        </div>
        <span class="shrink-0 rounded-lg bg-gray-200 px-2.5 py-1 text-xs font-semibold text-gray-600 dark:bg-gray-600 dark:text-gray-100">2026</span>
    </div>

    <div class="mt-7">
        <p class="text-sm font-medium text-gray-500 dark:text-gray-300">Pozostało Ci</p>
        <div class="mt-1 flex flex-wrap items-baseline gap-x-2 gap-y-1"><span class="text-4xl font-bold tracking-tight tabular-nums text-gray-900 dark:text-white sm:text-5xl">20</span><span class="text-base font-medium text-gray-500 dark:text-gray-200">dni</span></div>
    </div>

    <div class="mt-6">
        <div class="mb-2 flex items-center justify-between gap-3 text-sm"><span class="text-gray-600 dark:text-gray-200">Wykorzystano</span><span class="font-semibold tabular-nums text-gray-900 dark:text-white">8 z 28 dni</span></div>
        <div class="h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-600" role="progressbar" aria-label="Wykorzystanie puli urlopowej" aria-valuemin="0" aria-valuemax="100" aria-valuenow="29"><div class="h-full w-[29%] rounded-full bg-pink-500 transition-[width] duration-700 ease-out dark:bg-pink-400 motion-reduce:transition-none"></div></div>
        <p class="mt-2 text-xs text-gray-500 dark:text-gray-300">29% puli urlopowej wykorzystane</p>
    </div>

    <div class="mt-6 divide-y divide-gray-200 border-t border-gray-200 dark:divide-gray-600 dark:border-gray-600">
        @foreach([['bg-gray-400 dark:bg-gray-300', 'Przysługujący urlop', '26 dni'], ['bg-gray-400 dark:bg-gray-300', 'Zaległy urlop', '2 dni'], ['bg-pink-400', 'Wykorzystany urlop', '8 dni']] as [$dot, $label, $value])
            <div class="flex items-center justify-between gap-4 py-3"><div class="flex items-center gap-3"><span class="h-2 w-2 shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span><span class="text-sm text-gray-600 dark:text-gray-200">{{ $label }}</span></div><span class="text-sm font-semibold tabular-nums text-gray-900 dark:text-white">{{ $value }}</span></div>
        @endforeach
    </div>
</section>
