@props(['record', 'logs', 'sources' => [], 'defaultSource', 'createdLabel'])
    <ol class="space-y-5 text-sm">
        @foreach($logs as $log)
            @php
                $source = $sources[$log->subject_type.':'.$log->subject_id] ?? $defaultSource;
                $verb = match($log->event) { 'created' => 'Utworzono', 'deleted' => 'Usunięto', default => 'Zmieniono' };
                $labels = ['time' => 'Czas', 'time_in_work' => 'Czas w pracy', 'status' => 'Status', 'notes' => 'Notatka', 'note' => 'Treść', 'user_id' => 'Pracownik (ID)', 'task_id' => 'Zadanie (ID)', 'event_start_id' => 'START (ID)', 'event_stop_id' => 'STOP (ID)', 'company_id' => 'Firma (ID)', 'created_user_id' => 'Utworzył (ID)', 'info' => 'Informacja', 'location_id' => 'Lokalizacja (ID)'];
                $display = fn ($value) => is_bool($value) ? ($value ? 'Tak' : 'Nie') : (is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : ($value ?? '—'));
                $old = $log->properties['old'] ?? [];
                $empty = fn ($value) => $value === null || (is_string($value) && trim($value) === '') || $value === [];
                $changes = collect($log->properties['attributes'] ?? [])->filter(function ($value, $field) use ($old, $empty) {
                    if (in_array($field, ['created_at', 'updated_at'])) return false;
                    $before = $old[$field] ?? null;
                    if ($empty($before) && $empty($value)) return false;
                    if (array_key_exists($field, $old) && (is_scalar($before) && is_scalar($value) ? (string) $before === (string) $value : $before === $value)) return false;
                    return true;
                });
            @endphp
            @continue($changes->isEmpty() && !in_array($log->event, ['created', 'deleted']))
            <li class="border-l-2 border-green-200 pl-4 dark:border-green-800">
                <p class="font-semibold">{{ $verb }} {{ $source }}</p>
                <p class="mt-1 text-gray-500 dark:text-gray-400">{{ $log->created_at->format('d.m.Y H:i') }} · {{ $log->causer?->name ?? 'System' }}</p>
                <dl class="mt-2 space-y-1 break-words">
                    @foreach($changes as $field => $value)
                        <div><dt class="inline font-medium">{{ $labels[$field] ?? $field }}:</dt> <dd class="inline [overflow-wrap:anywhere]">@if(array_key_exists($field, $old)){{ $display($old[$field]) }} → @endif{{ $display($value) }}</dd></div>
                    @endforeach
                </dl>
            </li>
        @endforeach
        @if($record->created_at && !$logs->contains(fn ($log) => $log->subject_type === get_class($record) && (int) $log->subject_id === (int) $record->id && $log->event === 'created'))
            <li class="border-l-2 border-green-200 pl-4 dark:border-green-800">
                <p class="font-semibold">{{ $createdLabel }}</p>
                <p class="mt-1 text-gray-500 dark:text-gray-400">{{ $record->created_at->format('d.m.Y H:i') }} · {{ $record->created_user?->name ?? 'System' }}</p>
            </li>
        @endif
        @if($logs->isEmpty() && !$record->created_at)<li class="text-gray-500 dark:text-gray-400">Brak zapisanych zmian.</li>@endif
    </ol>
