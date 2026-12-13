@php
    $people = array_map(function ($person) {
        [$name, $position, $type, $severity, $start, $stop, $workedTime, $timing, $message] = $person;

        return [
            new \App\Models\User(['name' => $name, 'position' => $position, 'role' => 'użytkownik']),
            [
                'type' => $type, 'status' => $severity, 'start' => $start, 'stop' => $stop,
                'worked_time' => $workedTime, 'timing' => $timing, 'message' => $message,
            ],
        ];
    }, [
        ['Alicja Przykład', 'Specjalistka', 'rcp', 'success', '2026-12-02 08:00', null, null, '(Jeszcze niepełny dzień)', 'W trakcie pracy.'],
        ['Michał Przykład', 'Pracownik terenowy', 'rcp', 'warning', '2026-12-02 08:14', null, null, '(Start spóźniony) (Jeszcze niepełny dzień)', 'W trakcie pracy.'],
        ['Pola Przykład', 'Pracowniczka terenowa', 'leave', 'success', '2026-12-02', '2026-12-04', null, 'urlop wypoczynkowy', 'Wniosek.'],
    ]);
@endphp
<div class="rcp-demo min-w-0 overflow-hidden rounded-[2rem] border border-gray-300 bg-white text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
    <div class="border-b border-gray-200 px-4 py-4 dark:border-gray-600 sm:px-6">
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Dane demonstracyjne</p>
            <h3 class="text-sm font-semibold">Lista zespołu</h3>
        </div>
    </div>

    {{-- Układ listy Zespół z pominięciem operacji na kontach pracowników. --}}
    <div class="hidden overflow-x-auto focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-green-600 md:block" tabindex="0" role="region" aria-label="Tabela zespołu">
        <table class="w-full text-left text-sm text-gray-900 dark:text-gray-400">
            <thead class="bg-gray-50 text-xs uppercase text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                <tr>
                    <th scope="col" class="px-6 py-3">Pracownik</th>
                    <th scope="col" class="px-4 py-3 text-center">Obecność</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($people as [$employee, $status])
                    <tr class="text-center hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="min-w-[13rem] px-4 py-3 align-middle">
                            <x-team-user-identity :user="$employee" :linked="false" />
                        </td>
                        <td class="min-w-[10rem] px-4 py-3">@include('module-rcp-demo.team-presence')</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <ul class="grid gap-3 p-4 md:hidden">
        @foreach ($people as [$employee, $status])
            <li class="flex min-w-0 flex-col gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                <x-team-user-identity :user="$employee" :linked="false" />
                <div>@include('module-rcp-demo.team-presence')</div>
            </li>
        @endforeach
    </ul>
</div>
