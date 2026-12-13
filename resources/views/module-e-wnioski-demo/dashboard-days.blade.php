<x-status-cello class="!tracking-wide !text-blue-300">{{ $row['days'] }} {{ $row['days'] === 1 ? 'dzień' : 'dni' }}</x-status-cello>
@if($row['working'] !== null)
    <x-status-orange class="!tracking-wide !text-orange-300">{{ $row['working'] }} robocze</x-status-orange>
    <x-status-green class="!tracking-wide !text-green-300">{{ $row['free'] }} wolne</x-status-green>
@endif
