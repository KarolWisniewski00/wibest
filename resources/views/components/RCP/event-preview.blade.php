@props(['event', 'label', 'flat' => false, 'showHeading' => true])
<section class="min-w-0 space-y-4 {{ $flat ? '' : 'rounded-2xl bg-gray-50 p-5 dark:bg-gray-900/40' }}">
    @if($showHeading)<h3 class="flex items-center gap-2 font-semibold"><span class="h-2 w-2 rounded-full {{ $label === 'START' ? 'bg-green-400' : 'bg-rose-400' }}" aria-hidden="true"></span>{{ $label }}</h3>@endif
    @if($event)
        @if($showHeading)<p class="text-xl font-semibold tabular-nums">{{ \Carbon\Carbon::parse($event->time)->format('d.m.Y H:i:s') }}</p>@endif
        @php
            $location = $event->location;
        @endphp
        @if($location)
            @if(is_numeric($location->latitude) && is_numeric($location->longitude))
                @php
                    $coordinates = urlencode($location->latitude.','.$location->longitude);
                @endphp
                <a href="https://www.google.com/maps?q={{ $coordinates }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-xl focus-visible:ring-2 focus-visible:ring-green-300">
                    <iframe title="Lokalizacja {{ $label }}" src="https://maps.google.com/maps?q={{ $coordinates }}&z=15&output=embed" width="100%" height="240" style="border:0;pointer-events:none" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    <span class="mt-2 inline-flex items-center gap-2 text-sm text-green-700 dark:text-green-300"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>Otwórz mapę</span>
                </a>
            @endif
            @php
                $locationName = strcasecmp(trim((string) $location->name), 'Widget') === 0 ? null : $location->name;
                $locationAddress = strcasecmp(trim((string) $location->address), 'Widget') === 0 ? null : $location->address;
            @endphp
            @if($locationName || $locationAddress)
                <p class="break-words text-sm text-gray-600 dark:text-gray-300">{{ $locationName }}@if($locationAddress && $locationAddress !== $locationName)<span class="{{ $locationName ? 'mt-1 ' : '' }}block">{{ $locationAddress }}</span>@endif</p>
            @endif
        @else
            <p class="text-sm text-gray-500 dark:text-gray-400">Brak zapisanej lokalizacji.</p>
        @endif
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $label === 'STOP' ? 'Brak zdarzenia STOP.' : 'Brak zdarzenia START.' }}</p>
    @endif
</section>
