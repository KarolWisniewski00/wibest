<div class="planning-app planning-tablet planning-shadow mx-auto min-w-0 w-full max-w-4xl rounded-[2rem] border-[6px] border-gray-800 bg-gray-950 p-2 sm:border-[10px] sm:p-3">
    <div class="overflow-hidden rounded-[1.4rem] border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <div class="px-4 py-4 sm:px-6">
            <h2 class="text-2xl font-medium text-gray-900 dark:text-gray-50"><span aria-hidden="true">📅</span> Grafik</h2>
        </div>
        <div class="planning-tablet-schedule">
            <x-table-calendar :headers="array_merge(['Pracownik'], $days->keys()->all())" :items="$users" :check-box="false" :embedded="true" class="planning-compact-table" aria-label="Uproszczony grafik zespo?u">
                @foreach ($users as $user)
                    <x-row-planing-smart :user="$user" :read-only="true" />
                @endforeach
            </x-table-calendar>
        </div>
        <p class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">Grafik pracownika</p>
    </div>
</div>
