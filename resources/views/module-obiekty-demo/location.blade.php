@php
    $object = [
        'name' => 'Budowa Parkowa', 'address' => 'Warszawa · Mokotów',
        'lat' => 52.2083, 'lng' => 21.0250, 'radius' => 100, 'status' => 'active', 'url' => '#jak-dziala',
    ];
    $example = ['employee' => 'Pracownik demonstracyjny', 'object' => $object['name']];
    $start = $example + ['lat' => 52.2086, 'lng' => 21.0246, 'type' => 'START', 'time' => '07:00'];
    $stop = $example + ['lat' => 52.2081, 'lng' => 21.0255, 'type' => 'STOP', 'time' => '15:00'];
    $readingSets = [
        'inside' => [$start, $stop],
        'outside' => [$start, array_replace($stop, ['lng' => 21.02685])],
    ];
    $mapOptions = [
        'objects' => [$object], 'apiKey' => config('services.google.maps_key'),
        'readings' => $readingSets['inside'], 'stopColor' => '#fca5a5',
    ];
    $coordinates = $object['lat'].','.$object['lng'];
@endphp

<div class="objects-app min-w-0 overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-lg shadow-gray-900/5 dark:border-gray-700 dark:bg-gray-800" x-data="{ reading: 'inside' }">
    <div class="flex items-center gap-3 p-4 sm:px-6">
        <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-green-100 text-green-700 dark:bg-green-300/15 dark:text-green-300">
            <i class="fa-solid fa-location-dot fa-fw" aria-hidden="true"></i>
        </div>
        <div>
            <h3 class="font-bold">Lokalizacja obiektu</h3>
            <p class="text-sm text-gray-600 dark:text-gray-300">Budowa Parkowa · przykładowe odczyty GPS</p>
        </div>
    </div>

    <figure class="border-y border-gray-200 dark:border-gray-700"
        x-data="wibestObjectMaps({{ \Illuminate\Support\Js::from($mapOptions) }})"
        x-effect="updateReadings({{ \Illuminate\Support\Js::from($readingSets) }}[reading], { preserveCamera: true })">
        <div class="relative h-72 bg-gray-50 dark:bg-gray-900 sm:h-[24rem]">
            <div x-ref="cardMap" x-show="!message" class="h-full w-full" aria-label="Google Maps z promieniem obiektu i odczytami GPS"></div>
            <p x-show="message === 'Ładowanie mapy…'" role="status" class="flex h-full items-center justify-center px-4 text-center text-sm text-gray-600 dark:text-gray-300">Ładowanie Google Maps…</p>
            <template x-if="message && message !== 'Ładowanie mapy…'">
                <iframe title="Google Maps – położenie demonstracyjnego obiektu" src="https://maps.google.com/maps?q={{ $coordinates }}&amp;z=17&amp;output=embed" class="block h-full w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </template>
        </div>
        <figcaption class="flex flex-wrap items-center justify-between gap-x-3 px-4 sm:px-6">
            <p class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2 text-sm text-gray-600 dark:text-gray-300">
                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-green-600" aria-hidden="true"></span>START</span>
                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-red-300" aria-hidden="true"></span>STOP</span>
                <span>Promień 100 m</span>
            </p>
            <a href="https://www.google.com/maps/search/?api=1&amp;query={{ $coordinates }}" class="inline-flex min-h-11 items-center rounded-sm text-sm font-semibold text-green-700 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-600 dark:text-green-300">Otwórz w Google Maps</a>
        </figcaption>
    </figure>

    <div class="space-y-3 p-4 sm:p-6">
        <fieldset class="flex min-w-0 flex-wrap gap-2">
            <legend class="sr-only">Przykładowa sesja GPS</legend>
            @foreach (['inside' => 'Oba punkty w promieniu', 'outside' => 'STOP poza promieniem'] as $value => $label)
                <div>
                    <input type="radio" name="demo-gps" id="demo-gps-{{ $value }}" value="{{ $value }}" x-model="reading" @checked($loop->first) class="peer sr-only">
                    <label for="demo-gps-{{ $value }}" class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 peer-checked:border-green-600 peer-checked:bg-green-100 peer-checked:text-green-900 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-green-600 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700 dark:peer-checked:border-green-400 dark:peer-checked:bg-green-900/30 dark:peer-checked:text-green-200 dark:peer-focus-visible:outline-green-300">{{ $label }}</label>
                </div>
            @endforeach
        </fieldset>
        <p role="status" class="text-sm text-gray-600 dark:text-gray-300">
            <span x-show="reading === 'inside'"><strong class="text-gray-950 dark:text-white">Przypisana do obiektu.</strong> START i STOP mieszczą się w promieniu 100 m.</span>
            <span x-cloak x-show="reading === 'outside'"><strong class="text-gray-950 dark:text-white">Wymaga uwagi.</strong> Punkt STOP znajduje się poza obszarem obiektu.</span>
        </p>
    </div>
</div>
