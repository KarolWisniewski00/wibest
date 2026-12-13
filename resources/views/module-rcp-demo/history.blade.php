@php
    $employees = collect([
        'alicja' => ['Alicja Przykład', 'Specjalistka'],
        'michal' => ['Michał Przykład', 'Pracownik terenowy'],
        'pola' => ['Pola Przykład', 'Pracowniczka terenowa'],
    ])->map(fn ($person) => new \App\Models\User(['name' => $person[0], 'position' => $person[1], 'role' => 'użytkownik']));

    $records = collect([
        ['michal', '02.12.2026', '08:14', null, '03:12:00', null, null],
        ['pola', '01.12.2026', '07:00', '15:25', '08:25:00', 'Nadgodziny', 1500, 'Odbiór prac na obiekcie B.'],
        ['alicja', '01.12.2026', '08:00', '16:00', '08:00:00', 'Norma', 0, null, 'Dokumentacja z wizyty została przekazana kierownikowi.'],
        ['michal', '30.11.2026', '08:02', '15:50', '07:48:00', 'Brak normy', -720],
    ])->map(function ($record) use ($employees) {
        [$person, $date, $start, $stop, $duration, $label, $difference] = $record;

        return (object) [
            'employee' => $employees[$person], 'date' => $date, 'start' => $start, 'stop' => $stop,
            'status' => $stop ? 'Praca zakończona' : 'W trakcie pracy',
            'duration' => $duration, 'label' => $label, 'difference' => $difference,
            'task' => $record[7] ?? null, 'note' => $record[8] ?? null,
        ];
    });
    $tones = [
        'Brak normy' => 'bg-green-300/20 text-green-800 dark:text-green-300',
        'Norma' => 'bg-green-300 text-green-900',
        'Nadgodziny' => 'bg-indigo-300 text-indigo-950',
    ];
@endphp
<div class="rcp-demo mx-auto mt-14 min-w-0 overflow-hidden rounded-[2rem] border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
    <div class="border-b border-gray-100 p-5 dark:border-gray-700 sm:p-7">
        <h3 class="text-xl font-semibold">Historia czasu pracy · 30 listopada – 2 grudnia</h3>
    </div>
    <div class="p-3 sm:p-5">
        <div class="rcp-sessions-table hidden overflow-x-auto rounded-lg focus-visible:ring-2 focus-visible:ring-green-600 md:block" tabindex="0" role="region" aria-label="Tabela sesji RCP">
        <x-table :headers="['Pracownik', 'Status', 'Lokalizacja', 'Typ', 'Godziny / czas', 'Data', 'Klasyfikacja / notatka / uwagi']" :items="$records" :check-box="false">
            @foreach ($records as $session)
                <tr class="rcp-session-row group snap-center bg-white text-center transition-colors duration-200 hover:bg-gray-50 dark:bg-gray-800 dark:hover:bg-gray-700">
                    <td class="min-w-[18rem] px-5 py-4"><x-team-user-identity :user="$session->employee" :linked="false" :nowrap="true" /></td>
                    <td class="px-5 py-4"><x-RCP.work-session-status :work_session="$session" class="text-xs !font-medium" /></td>
                    <td class="px-5 py-4">
                        <div class="flex justify-center gap-1">
                            @include('module-rcp-demo.session-location')
                        </div>
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex flex-col items-center gap-1">
                            <span class="text-lg" aria-label="Sesja dzienna">⏱️</span>
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $tones[$session->label] ?? 'bg-yellow-300 text-gray-900' }}">RCP</span>
                        </div>
                    </td>
                    <td class="px-5 py-4 text-sm font-semibold tabular-nums">
                        <div class="flex flex-col items-center gap-2">
                            <span class="whitespace-nowrap text-gray-500 dark:text-gray-400">
                                {{ $session->start }} – {{ $session->stop ?? '—' }}
                            </span>
                            <span class="text-gray-900 dark:text-gray-50">{{ $session->duration }}</span>
                        </div>
                    </td>
                    <td class="whitespace-nowrap px-5 py-4"><x-status-cello>{{ $session->date }}</x-status-cello></td>
                    <td class="max-w-sm px-5 py-4">
                        @include('module-rcp-demo.session-classification', ['mobile' => false])
                        @include('module-rcp-demo.session-details')
                    </td>
                </tr>
            @endforeach
        </x-table>
        </div>
        <x-list :items="$records">
            {{-- Session card layout without the authenticated detail link and classification query. --}}
            @foreach ($records as $session)
                <li class="rounded-2xl border border-gray-200 bg-white p-4 text-xs leading-relaxed text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    <div class="flex flex-col items-start gap-2 [&>*]:m-0">
                        <x-RCP.work-session-status :work_session="$session" class="text-xs !font-medium" />
                        <x-status-cello class="text-xs !font-medium">{{ $session->date }}</x-status-cello>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                        <div class="flex flex-col items-center gap-1">
                            <span aria-label="Sesja dzienna">⏱️</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $tones[$session->label] ?? 'bg-yellow-300 text-gray-900' }}">RCP</span>
                        </div>
                        <div class="flex flex-col items-center gap-1 [&>*]:m-0">
                            <x-status-dark class="tabular-nums">
                                {{ $session->start }} – {{ $session->stop ?? '—' }}
                            </x-status-dark>
                            <span class="font-medium tabular-nums">{{ $session->duration }}</span>
                        </div>
                        @include('module-rcp-demo.session-location')
                    </div>
                    @include('module-rcp-demo.session-classification', ['mobile' => true])
                    @include('module-rcp-demo.session-details')
                    <div class="mt-3 border-t border-gray-200 pt-3 font-semibold dark:border-gray-600">
                        <x-team-user-identity :user="$session->employee" :linked="false" />
                    </div>
                </li>
            @endforeach
        </x-list>
    </div>
</div>
