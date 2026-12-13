@php
    $previewRows = [
        ['request' => $demoRequests[0], 'status' => 'oczekujące', 'start' => '2026-12-16', 'end' => '2026-12-16', 'days' => 1, 'working' => null, 'free' => null],
        ['request' => $demoRequests[1], 'status' => 'zaakceptowane', 'start' => '2026-11-26', 'end' => '2026-11-27', 'days' => 2, 'working' => 2, 'free' => 0],
        ['request' => $demoRequests[2], 'status' => 'zaakceptowane', 'start' => '2026-11-23', 'end' => '2026-11-27', 'days' => 5, 'working' => 5, 'free' => 0],
    ];
    $statusColors = [
        'oczekujące' => '!text-yellow-300',
        'zaakceptowane' => '!text-green-300',
    ];
@endphp

<div class="system-font" x-data="{ realized: {} }">
    <ul class="grid gap-3 md:hidden" aria-label="Przykładowe wnioski">
        @foreach($previewRows as $index => $row)
            @php
                $request = clone $row['request'];
                $request->forceFill([
                    'start_date' => $row['start'],
                    'end_date' => $row['end'],
                    'days' => $row['days'],
                    'working_days' => $row['working'],
                    'non_working_days' => $row['free'],
                ]);
            @endphp
            <x-card-leave :leave="$request" :show-details="false">
                <x-slot:status>
                    @include('module-e-wnioski-demo.dashboard-status')
                </x-slot:status>
                <x-slot:actions>
                    @if($row['status'] === 'zaakceptowane')
                        <div class="flex items-center gap-2">
                            <x-status-dark class="text-xs">Zrealizowano</x-status-dark>
                            @include('module-e-wnioski-demo.realization-toggle')
                        </div>
                    @endif
                </x-slot:actions>
            </x-card-leave>
        @endforeach
    </ul>

    <div class="hidden rounded-2xl shadow-[0_24px_64px_-32px_rgba(88,28,75,0.42)] md:block dark:shadow-black/40">
        <table class="w-full border-separate border-spacing-0 text-center text-sm text-gray-900 dark:text-gray-100">
            <caption class="sr-only">Przykładowe wnioski</caption>
            <thead class="text-xs text-gray-700 uppercase dark:text-gray-300 [&_th]:bg-gray-50 dark:[&_th]:bg-gray-700">
                <tr>
                    <th scope="col" class="rounded-l-xl px-2 py-2 text-start">Pracownik</th>
                    <th scope="col" class="px-2 py-2 text-center">Status</th>
                    <th scope="col" class="px-2 py-2 text-center">Ikona</th>
                    <th scope="col" class="px-2 py-2 text-center">Wniosek</th>
                    <th scope="col" class="px-2 py-2 text-center">Kiedy</th>
                    <th scope="col" class="rounded-r-xl px-2 py-2 text-center">Zrealizowano</th>
                </tr>
            </thead>
            <tbody class="before:table-row before:h-3 before:content-[''] [&_td]:border-b [&_td]:border-gray-200 [&_td]:bg-white dark:[&_td]:border-gray-700 dark:[&_td]:bg-gray-800 [&_tr:first-of-type_td:first-child]:rounded-tl-xl [&_tr:first-of-type_td:last-child]:rounded-tr-xl [&_tr:last-child_td:first-child]:rounded-bl-xl [&_tr:last-child_td:last-child]:rounded-br-xl [&_tr:last-child_td]:border-b-0">
                @foreach($previewRows as $index => $row)
                    @php
                        $request = $row['request'];
                        $start = \Carbon\Carbon::parse($row['start'])->locale('pl');
                        $end = \Carbon\Carbon::parse($row['end']);
                        $dateLabel = $start->isSameDay($end)
                            ? $start->translatedFormat('d.m, l')
                            : $start->format('d.m').' – '.$end->format('d.m');
                    @endphp
                    <tr>
                        <td class="py-4 pl-2 pr-1 lg:min-w-[18rem] lg:px-5">
                            <x-team-user-identity :user="$request->user" :linked="false" />
                        </td>
                        <td class="px-2 py-3">
                            @include('module-e-wnioski-demo.dashboard-status')
                        </td>
                        <td class="px-2 py-3">
                            <div class="flex flex-col items-center gap-1">
                                <span class="text-xl" aria-hidden="true">{{ config('leavetypes.icons.'.$request->type) }}</span>
                                <x-label-pink>{{ config('leavetypes.shortType.'.$request->type) }}</x-label-pink>
                            </div>
                        </td>
                        <td class="px-2 py-3">
                            <div class="flex flex-wrap justify-center gap-x-2 gap-y-1 text-xs">
                                @include('module-e-wnioski-demo.dashboard-days')
                            </div>
                            <p class="mt-1.5 text-xs font-semibold uppercase tracking-wide text-gray-700 dark:text-gray-300">{{ $request->type }}</p>
                        </td>
                        <td class="px-2 py-3 text-xs tabular-nums">
                            <x-status-cello class="!tracking-wide !text-blue-700 dark:!text-cello-300">{{ $dateLabel }}</x-status-cello>
                        </td>
                        <td class="py-3 pl-2 pr-3 lg:pr-5">
                            @if($row['status'] === 'zaakceptowane')
                                @include('module-e-wnioski-demo.realization-toggle')
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
