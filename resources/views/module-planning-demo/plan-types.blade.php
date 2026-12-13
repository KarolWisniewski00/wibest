@php($monday = $days->keys()->first())
@php($tuesday = $days->keys()->get(1))

<div class="mt-9 grid gap-6 md:grid-cols-2 lg:mt-12">
    <x-team-info-card class="planning-shadow border border-gray-200 dark:border-gray-700">
        <div>
            <h3 class="text-2xl font-black tracking-tight">Stały plan pracy</h3>
            <p class="mt-3 leading-7 text-gray-600 dark:text-gray-300">Ustaw raz i korzystaj każdego tygodnia. Na przykład od poniedziałku do piątku, od 07:00 do 15:00.</p>
        </div>
        <div class="planning-app planning-type-tile mt-auto">
            <x-cell-calendar-user-planing :user="$users[0]" :obj="null" obj_status="static" :date-info="$monday" />
        </div>
    </x-team-info-card>
    <x-team-info-card class="planning-shadow border border-gray-200 dark:border-gray-700">
        <div>
            <h3 class="text-2xl font-black tracking-tight">Zmienny plan pracy</h3>
            <p class="mt-3 leading-7 text-gray-600 dark:text-gray-300">Dopasuj harmonogram do tego, jak pracuje Twój zespół. Ustal godziny osobno dla każdego dnia i pracownika.</p>
        </div>
        <div class="planning-app planning-type-tile mt-auto grid grid-cols-2 gap-3">
            @foreach (array_slice(array_keys($users[1]->objs), 0, 2) as $key)
                <div class="min-w-0">
                    <p class="mb-2 text-center text-sm font-semibold">{{ ucfirst($days[$key]->translatedFormat('l')) }}</p>
                    <x-cell-calendar-user-planing :user="$users[1]" :obj="$users[1]->objs[$key]" obj_status="work" :date-info="$key" />
                </div>
            @endforeach
        </div>
    </x-team-info-card>
</div>
