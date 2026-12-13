@php
    $start = (object) [
        'time' => '2026-12-02 08:02:00',
        'location' => (object) ['latitude' => 52.22, 'longitude' => 21.01, 'name' => 'Obiekt demonstracyjny A', 'address' => 'Przykładowy punkt · Warszawa'],
    ];
    $stop = (object) [
        'time' => '2026-12-02 16:08:00',
        'location' => (object) ['latitude' => 52.23, 'longitude' => 21.02, 'name' => 'Obiekt demonstracyjny B', 'address' => 'Przykładowy punkt · Warszawa'],
    ];
@endphp
<div class="rcp-demo rcp-location-preview rcp-shadow min-w-0 rounded-[2rem] border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800 sm:p-7 lg:p-8">
    <div class="grid min-w-0 gap-8 sm:grid-cols-2">
        <x-RCP.event-preview :event="$start" label="START" :flat="true" />
        <x-RCP.event-preview :event="$stop" label="STOP" :flat="true" />
    </div>
</div>
