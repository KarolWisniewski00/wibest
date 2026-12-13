<div class="planning-app">
    <div class="bg-white dark:bg-gray-800">
        <div class="px-4 py-4 sm:px-6">
            <h2 class="text-2xl font-medium text-gray-900 dark:text-gray-50"><span aria-hidden="true">📅</span> Grafik</h2>
        </div>
        <div class="flex items-center justify-center sm:justify-start gap-2 mb-4 mx-4">
            <button type="button" data-planning-month="-1" aria-label="Poprzedni miesiąc" class="w-9 h-9 flex items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-700 transition-all duration-200"><i class="fa-solid fa-chevron-left text-sm" aria-hidden="true"></i></button>
            <div data-planning-month-label class="min-w-[180px] text-center px-5 py-2 h-9 rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-white font-semibold tracking-wide select-none">{{ ucfirst($days->first()->translatedFormat('F Y')) }}</div>
            <button type="button" data-planning-month="1" aria-label="Następny miesiąc" class="w-9 h-9 flex items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-700 transition-all duration-200"><i class="fa-solid fa-chevron-right text-sm" aria-hidden="true"></i></button>
        </div>

        <div class="overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-600" tabindex="0" role="region" aria-label="Przewijany grafik zespołu">
            <x-table-calendar :headers="array_merge(['Pracownik'], $days->keys()->all())" :items="$users" :check-box="false"
                :embedded="true" class="planning-week-table max-lg:min-w-[64rem]" aria-label="Tygodniowy grafik zespołu">
                @foreach ($users as $user)
                    <x-row-planing :user="$user" :read-only="true" />
                @endforeach
            </x-table-calendar>
        </div>
    </div>
    <p class="px-2 pb-1 pt-3 text-center text-xs leading-5 text-gray-600 dark:text-gray-400">
        <span class="lg:hidden">Przesuń grafik w bok, aby zobaczyć kolejne dni. </span>Dane demonstracyjne. STA oznacza plan stały, ZMI zmianę. Puste pola to dni bez zaplanowanej pracy.
    </p>
</div>
