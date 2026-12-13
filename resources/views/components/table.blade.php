@props([
    'headers' => [],
    'separatedHeader' => false,
    'items' => collect(),
    'emptyMessage' => 'Brak danych do wyświetlenia.',
    'checkBox' => true,
    'radio' => false,
    'showMobile' => false, // nowa zmienna
])
<div class="overflow-auto {{ $separatedHeader ? 'leave-table-separated' : 'rounded-lg' }}">
@if($separatedHeader)
<style>
.leave-table-separated table { border-collapse: separate; border-spacing: 0; }
.leave-table-separated thead { background: transparent; }
.leave-table-separated thead th { background: #f9fafb; padding-top: 1rem; padding-bottom: 1rem; }
@media (prefers-color-scheme: dark) {
    .leave-table-separated thead th { background: #374151; }
}
.leave-table-separated thead th:first-child { border-radius: .75rem 0 0 .75rem; }
.leave-table-separated thead th:last-child { border-radius: 0 .75rem .75rem 0; }
.leave-table-separated tbody::before { content: ''; display: table-row; height: 12px; }
.leave-table-separated tr[data-leave-record] { background: transparent; }
.leave-table-separated tr[data-leave-record] > td { background: #fff; transition: background-color 150ms ease; }
.leave-table-separated tr[data-leave-record] > td:first-child { border-radius: .75rem 0 0 .75rem; }
.leave-table-separated tr[data-leave-record] > td:last-child { border-radius: 0 .75rem .75rem 0; }
.leave-table-separated tr[data-leave-record]:hover > td,
.leave-table-separated tr[data-leave-record]:focus-within > td { background: #f3f4f6; }
@media (prefers-color-scheme: dark) {
    .leave-table-separated tr[data-leave-record] > td { background: #1f2937; }
    .leave-table-separated tr[data-leave-record]:hover > td,
    .leave-table-separated tr[data-leave-record]:focus-within > td { background: #374151; }
}
</style>
@endif
    <table id="table"
        class="w-full text-sm text-left text-gray-900 dark:text-gray-400 {{ $showMobile ? 'table-auto md:table' : 'hidden md:table' }}">
        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-300">
            <tr>
                @if($checkBox)
                    @if($role == 'admin' || $role == 'właściciel')
                        <th class="px-2 py-2 hidden md:table-cell">
                            @if(!$radio)
                                <x-flex-center>
                                    <input type="checkbox"
                                        class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 dark:focus:ring-blue-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600">
                                </x-flex-center>
                            @endif
                        </th>
                    @endif
                @endif

                @foreach ($headers as $header)
                    @if(in_array($header, ['Nazwa', 'Pracownik', 'Przełożony']))
                        <th scope="col" class="px-2 py-2 text-start">
                            {{ $header }}
                        </th>
                    @else
                        <th scope="col" class="px-2 py-2 text-center">
                            {{ $header }}
                        </th>
                    @endif
                @endforeach
            </tr>
        </thead>

        <tbody id="body">
            @if ($items->isEmpty())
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
