<div class="reports-app bg-white dark:bg-gray-800">
    <x-container-header class="!p-3 sm:!px-5 sm:!py-4">
        <p class="text-xl font-medium text-gray-900 dark:text-gray-50"><span aria-hidden="true">👥</span> Lista obecności</p>
    </x-container-header>
    @if($users->isEmpty())
        <p class="border-t border-gray-100 px-5 py-8 text-sm text-gray-600 dark:border-gray-700 dark:text-gray-300">Brak pracowników pasujących do wyszukiwania.</p>
    @else
        <div class="reports-scroll" tabindex="0" role="region" aria-label="Tabela listy obecności">
            <x-table-calendar :headers="['Nazwa', ...$days->keys()->all()]" :items="$users" :check-box="false" :embedded="true" class="reports-presence" aria-label="Lista obecności – dane przykładowe">
                @foreach($users as $user)
                    <x-row-raport :user="$user" :embedded="true" />
                @endforeach
            </x-table-calendar>
        </div>
    @endif
</div>
