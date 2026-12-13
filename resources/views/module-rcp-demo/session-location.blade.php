<x-status-green title="Lokalizacja START">
    <i class="fa-solid fa-location-dot mx-1" aria-hidden="true"></i><span class="sr-only">Lokalizacja START</span>
</x-status-green>
@if ($session->stop)
    <x-status-red title="Lokalizacja STOP">
        <i class="fa-solid fa-location-dot mx-1" aria-hidden="true"></i><span class="sr-only">Lokalizacja STOP</span>
    </x-status-red>
@endif
