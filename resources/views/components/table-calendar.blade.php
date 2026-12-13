@props([
'headers' => [],
'items' => collect(),
'loading' => false,
'emptyMessage' => 'Brak danych do wyświetlenia.',
'checkBox' => true,
'embedded' => false,
])
<div @unless($embedded) id="max-h-js" @endunless class="{{ $embedded ? 'rounded-lg' : 'overflow-auto rounded-lg' }}">
    @unless($embedded)
        <script>
        function updateMaxHeight() {
            var $elem = $('#max-h-js');
            var rect = $elem[0].getBoundingClientRect();

            // Odległość od dolnej krawędzi ekranu
            var distanceToBottom = $(window).height() - rect.top;

            if (window.innerWidth < 768) {
                var maxHeight = Math.floor(distanceToBottom - 32);
            } else {
                var maxHeight = Math.floor(distanceToBottom - 48);
            }


            // Ustawiamy max-height
            $elem.css('max-height', maxHeight + 'px');
        }

        // Wywołanie na start
        updateMaxHeight();

        // Aktualizacja przy zmianie rozmiaru okna
        $(window).on('resize', updateMaxHeight);

        // Aktualizacja przy scrollowaniu
        $(window).on('scroll', updateMaxHeight);
    </script>
    @endunless
    <table @unless($embedded) id="table" @endunless {{ $attributes->merge(['class' => 'w-full text-sm text-left text-gray-500 dark:text-gray-400']) }}>
        <thead class="sticky top-0 z-40 text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-300">
            <tr @unless($embedded) id="head" @endunless>
                @if($checkBox)
                <th class="px-2 py-2 hidden md:table-cell sticky md:left-0 md:z-50 bg-gray-50 dark:bg-gray-700">
                    <x-flex-center>
                        <input type="checkbox" class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 dark:focus:ring-blue-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600">
                    </x-flex-center>
                </th>
                @endif
                @foreach ($headers as $header)
                @if(in_array($header, ['Nazwa', 'Pracownik']))
                @if($checkBox)
                <th scope="col" class="px-2 py-2 text-start sticky md:left-8 md:z-40 bg-gray-50 dark:bg-gray-700">{{ $header }}</th>
                @else
                <th scope="col" class="px-2 py-2 text-start sticky md:left-0 md:z-40 bg-gray-50 dark:bg-gray-700">{{ $header }}</th>
                @endif
                @else
                @php
                \Carbon\Carbon::setLocale('pl'); // język polski
                $date = \Carbon\Carbon::createFromFormat('d.m.y', $header);
                $isWeekend = $date->isWeekend();
                $isToday = $date->isToday();
                $dayOfWeek = $date->translatedFormat('D'); // skrót dnia tygodnia
                $dayMonth = $date->translatedFormat('j M'); // np. 1 sty
                $shadeClass = $isWeekend ? 'bg-gray-200 dark:bg-gray-600' : '';
                $shadeClassToday = $isToday ? 'bg-rose-300 text-gray-900' : '';
                if($isToday && $isWeekend){
                $shadeClass = $shadeClassToday;
                }
                @endphp
                <th scope="col" class="px-2 py-2 text-center date-column {{ $shadeClass }} {{ $shadeClassToday }} min-w-40">
                    <div>{{ $dayOfWeek }}</div>
                    <div>{{ $dayMonth }}</div>
                </th>
                @endif
                @endforeach
            </tr>
        </thead>

        <tbody @unless($embedded) id="body" @endunless>
            @if ($loading)
            {{ $slot }}
            @elseif ($items->isEmpty())
            <tr class="bg-white dark:bg-gray-800">
                <td colspan="999" class="px-2 py-2">
                    <x-empty-place />
                </td>
            </tr>
            @else
            {{ $slot }}
            @endif
        </tbody>
    </table>
</div>
