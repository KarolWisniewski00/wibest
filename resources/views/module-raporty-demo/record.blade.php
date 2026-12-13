<div class="reports-app bg-white dark:bg-gray-800">
    <x-container-header class="flex-wrap gap-2 !p-3 sm:!px-5 sm:!py-4">
        <p class="text-xl font-medium text-gray-900 dark:text-gray-50"><span aria-hidden="true">⏱️</span> Ewidencja czasu pracy</p>
        <x-button-link-neutral href="{{ asset('module-raporty/ewidencja-przyklad.pdf') }}" :download="$recordDownloadName" class="!min-h-11 gap-2 text-xs">
            <i class="fa-solid fa-download fa-fw" aria-hidden="true"></i>
            Pobierz<span class="sr-only"> przykładowy dokument</span>
        </x-button-link-neutral>
    </x-container-header>
    @if($users->isEmpty())
        <p class="border-t border-gray-100 px-5 py-8 text-sm text-gray-600 dark:border-gray-700 dark:text-gray-300">Brak pracowników pasujących do wyszukiwania.</p>
    @else
        <div class="reports-scroll" tabindex="0" role="region" aria-label="Tabela ewidencji czasu pracy">
            <x-table-sheet :headers="['Nazwa', 'Zaplanowany czas pracy', 'Wnioski + Czas pracy', 'Czas pracy', 'Nadgodziny', 'Brak normy', 'Wnioski']" :items="$users" :check-box="false" :attendance="true" :embedded="true" class="reports-record" aria-label="Ewidencja czasu pracy – dane przykładowe">
                @foreach($users as $user)
                    <x-row-attendance :user="$user" :embedded="true" />
                @endforeach
            </x-table-sheet>
        </div>
    @endif
</div>
