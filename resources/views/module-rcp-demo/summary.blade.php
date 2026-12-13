<div class="rcp-demo rcp-object-summary rcp-shadow min-w-0 rounded-[2rem] border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800 sm:p-7"
    x-data="{ reportLoading: false }">
    <p class="text-xs text-gray-500 dark:text-gray-400">Podsumowanie · listopad</p>
    <h3 class="mt-2 text-xl font-semibold">Czas pracy na obiekcie</h3>

    @include('admin.object.partials.work-cards', [
        'preview' => true,
        'workReport' => ['stats' => [
            'seconds' => 168 * 3600,
            'attention' => 1,
            'attention_seconds' => 2 * 3600,
            'under' => ['count' => 2, 'seconds' => 7 * 3600],
            'normal' => ['count' => 18, 'seconds' => 144 * 3600],
            'overtime' => ['count' => 2, 'seconds' => 17 * 3600],
        ]],
    ])
</div>
