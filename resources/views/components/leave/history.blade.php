@props(['leave'])
@php
    $entries = $leave->exists ? $leave->activities->sortByDesc('id') : collect();
    $labels = ['type' => 'Rodzaj', 'status' => 'Status', 'start_date' => 'Od', 'end_date' => 'Do', 'manager_id' => 'Przełożony (ID)', 'user_id' => 'Pracownik (ID)', 'days' => 'Dni kalendarzowe', 'working_days' => 'Dni robocze', 'non_working_days' => 'Dni wolne', 'is_used' => 'Zrealizowano'];
@endphp
<ol class="space-y-5 text-sm">
    @foreach($entries as $entry)
        <li class="border-l-2 border-pink-200 pl-4 dark:border-pink-800">
            <p class="font-semibold">{{ match($entry->event) { 'created' => 'Utworzono wniosek', 'deleted' => 'Usunięto wniosek', default => 'Zmieniono wniosek' } }}</p>
            <p class="mt-1 text-gray-500 dark:text-gray-400">{{ $entry->created_at->format('d.m.Y H:i') }} · {{ $entry->causer?->name ?? 'System' }}</p>
            <dl class="mt-2 space-y-1 break-words">
                @foreach($entry->properties->get('attributes', []) as $field => $value)
                    @php
                        $old = data_get($entry->properties->get('old', []), $field);
                        $display = fn ($v) => $field === 'is_used' ? ($v ? 'Tak' : 'Nie') : ($v ?? '—');
                    @endphp
                    <div><dt class="inline font-medium">{{ $labels[$field] ?? $field }}:</dt> <dd class="inline">@if($entry->event !== 'created'){{ $display($old) }} → @endif{{ $display($value) }}</dd></div>
                @endforeach
            </dl>
        </li>
    @endforeach
    @if(!$entries->contains('event', 'created') && $leave->created_at)
        <li class="border-l-2 border-pink-200 pl-4 dark:border-pink-800"><p class="font-semibold">Utworzono wniosek</p><p class="mt-1 text-gray-500 dark:text-gray-400">{{ $leave->created_at->format('d.m.Y H:i') }}</p></li>
    @endif
</ol>
@if($entries->isEmpty())<p class="text-sm text-gray-500 dark:text-gray-400">Brak zapisanych zmian. Historia jest rejestrowana od teraz.</p>@endif
