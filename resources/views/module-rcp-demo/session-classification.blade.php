@if ($session->label)
@php
    $label = $session->label;
    $difference = $session->difference;
    $formatDuration = [\App\Services\Objects\ObjectWorkReport::class, 'duration'];
@endphp
@if ($mobile)
    <div class="mt-3 w-full border-t border-gray-200 pt-3 dark:border-gray-600 [@media(prefers-color-scheme:light)]:border-gray-300">
        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $tones[$label] }}">{{ $label }}</span>
        <p class="mt-2 text-xs leading-5 {{ $difference > 0 ? 'text-indigo-700 dark:text-indigo-200' : 'text-green-800 dark:text-green-200' }}" title="Bilans całego dnia pracownika">
            @if ($difference < 0)
                Brakuje {{ $formatDuration(-$difference) }}
            @elseif ($difference > 0)
                +{{ $formatDuration($difference) }} ponad normę
            @else
                Norma zrealizowana
            @endif
        </p>
        <p class="mt-1 text-[10px] text-gray-500 dark:text-gray-300">Bilans dnia · Norma dnia: {{ $formatDuration(8 * 3600) }}</p>
    </div>
@else
    <div class="flex flex-col items-center gap-3 text-sm text-gray-700 dark:text-gray-200">
        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $tones[$label] }}">{{ $label }}</span>
        <span class="text-xs" title="Bilans całego dnia pracownika">Bilans dnia: {{ $difference >= 0 ? '+' : '−' }}{{ $formatDuration(abs($difference)) }} · Norma: {{ $formatDuration(8 * 3600) }}</span>
    </div>
@endif
@endif
