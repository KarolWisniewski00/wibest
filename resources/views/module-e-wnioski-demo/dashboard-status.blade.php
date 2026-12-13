<x-dynamic-component :component="$row['status'] === 'oczekujące' ? 'status-yellow' : 'status-green'"
    class="text-xs !tracking-wide lg:!tracking-widest {{ $statusColors[$row['status']] }}">
    <span aria-live="polite" x-text="realized[{{ $index }}] ? 'zrealizowane' : @js($row['status'])">{{ $row['status'] }}</span>
</x-dynamic-component>
