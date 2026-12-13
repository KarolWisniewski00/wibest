@php
    $objects = [
        ['name' => 'Budowa Parkowa', 'type' => 'budowa', 'location' => 'Warszawa · Mokotów', 'status' => 'active', 'radius' => 100, 'hours' => 152, 'sessions' => 19],
        ['name' => 'Magazyn Północ', 'type' => 'magazyn', 'location' => 'Warszawa · Białołęka', 'status' => 'active', 'radius' => 75, 'hours' => 48, 'sessions' => 6],
        ['name' => 'Biuro Centrum', 'type' => 'biuro', 'location' => 'Warszawa · Śródmieście', 'status' => 'planned', 'radius' => 50, 'hours' => 0, 'sessions' => 0],
    ];
    $statusColors = [
        'active' => 'bg-green-100 text-green-800 dark:bg-green-300/10 dark:text-green-300',
        'planned' => 'bg-blue-100 text-blue-800 dark:bg-blue-300/10 dark:text-blue-300',
    ];
@endphp

<div class="objects-app grid bg-white dark:bg-gray-800 md:grid-cols-[minmax(0,6fr)_minmax(0,5fr)]" x-data="{ selected: 0 }">
    <div class="min-w-0 p-4 sm:p-6">
        <div class="flex items-center gap-3 border-b border-gray-200 pb-4 dark:border-gray-700">
            <x-object.type-icon compact />
            <div>
                <h2 class="text-lg font-bold">Twoje obiekty</h2>
                <p class="text-sm text-gray-600 dark:text-gray-300">Dane przykładowe · listopad 2026</p>
            </div>
        </div>

        <fieldset class="mt-4 min-w-0 space-y-2">
            <legend class="sr-only">Wybierz obiekt, aby zobaczyć jego szczegóły</legend>
            @foreach ($objects as $object)
                <div>
                    <input type="radio" name="demo-object" id="demo-object-{{ $loop->index }}" value="{{ $loop->index }}" x-model.number="selected" @checked($loop->first) class="peer sr-only" aria-controls="demo-object-details">
                    <label for="demo-object-{{ $loop->index }}" class="flex min-h-11 cursor-pointer flex-wrap items-center gap-x-3 gap-y-2 rounded-xl border border-gray-200 px-3 py-3 hover:bg-gray-50 peer-checked:border-green-500 peer-checked:bg-green-50 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-green-600 dark:border-gray-600 dark:hover:bg-gray-800 dark:peer-checked:border-green-400 dark:peer-checked:bg-green-900/20 dark:peer-focus-visible:outline-green-300">
                        <x-object.type-icon :type="$object['type']" compact />
                        <span class="min-w-0 flex-1 basis-28">
                            <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="font-semibold text-gray-950 dark:text-white">{{ $object['name'] }}</span>
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $statusColors[$object['status']] }}">{{ \App\Models\WorkObject::STATUSES[$object['status']] }}</span>
                            </span>
                            <span class="mt-1 block text-sm text-gray-600 dark:text-gray-300">
                                <i class="fa-solid fa-location-dot fa-fw" aria-hidden="true"></i> {{ $object['location'] }}
                            </span>
                        </span>
                        <span class="ml-auto whitespace-nowrap text-sm font-bold tabular-nums text-gray-700 dark:text-gray-200">
                            <i class="fa-regular fa-clock fa-fw" aria-hidden="true"></i> {{ $object['hours'] }} godz.
                        </span>
                    </label>
                </div>
            @endforeach
        </fieldset>
    </div>

    <div id="demo-object-details" class="min-w-0 border-t border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-900/40 sm:p-6 md:border-l md:border-t-0">
        <h3 class="text-sm font-bold text-gray-600 dark:text-gray-300">Informacje o obiekcie</h3>
        @foreach ($objects as $object)
            <div class="mt-2" x-show="selected === {{ $loop->index }}" @if (!$loop->first) x-cloak @endif>
                <p class="text-xl font-bold text-gray-950 dark:text-white">{{ $object['name'] }}</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ \App\Models\WorkObject::TYPES[$object['type']] }} · Promień {{ $object['radius'] }} m</p>
                <div class="mt-4 [&_.opacity-70]:opacity-100"><x-object.status-card :status="$object['status']" /></div>
                <dl class="mt-4 grid grid-cols-2 gap-3">
                    <div class="min-w-0 rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-800">
                        <dt class="text-sm text-gray-600 dark:text-gray-300">Czas na obiekcie</dt>
                        <dd class="mt-1 text-xl font-bold tabular-nums text-gray-950 dark:text-white">{{ $object['hours'] }} godz.</dd>
                    </div>
                    <div class="min-w-0 rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-800">
                        <dt class="text-sm text-gray-600 dark:text-gray-300">Sesje RCP</dt>
                        <dd class="mt-1 text-xl font-bold tabular-nums text-gray-950 dark:text-white">{{ $object['sessions'] }}</dd>
                    </div>
                </dl>
            </div>
        @endforeach
    </div>
</div>
