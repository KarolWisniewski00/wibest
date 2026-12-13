@php
    $demoRequests = $demoRequests ?? collect([$demoLeave]);
@endphp

<div class="system-font min-w-0 text-gray-900 dark:text-gray-100">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Dane demonstracyjne</p>
            <h3 class="text-lg font-semibold">Do rozpatrzenia</h3>
        </div>
        <div class="flex min-h-9 items-center gap-2 rounded-xl bg-gray-100 px-4 py-2 text-sm font-semibold dark:bg-gray-700">
            <i class="fa-solid fa-calendar" aria-hidden="true"></i> Grudzień 2026
        </div>
    </div>

    <div class="hidden overflow-x-auto md:block" tabindex="0" role="region" aria-label="Lista wniosków do rozpatrzenia">
        <x-table :separated-header="true" :headers="['Pracownik', 'Status', 'Wniosek', 'Kiedy', 'Akcje']" :items="$demoRequests" :checkBox="false">
            @foreach($demoRequests as $request)
                @php
                    $start = \Carbon\Carbon::parse($request->start_date);
                    $end = \Carbon\Carbon::parse($request->end_date);
                @endphp
                <tr data-leave-record class="text-center">
                    <td class="min-w-[14rem] px-5 py-4"><x-team-user-identity :user="$request->user" :linked="false" :compact="true" /></td>
                    <td class="px-3 py-4"><x-leave-status>{{ $request->status }}</x-leave-status></td>
                    <td class="min-w-[12rem] px-3 py-4">
                        <div class="flex items-center justify-center gap-3">
                            <span class="text-xl" aria-hidden="true">{{ config('leavetypes.icons.'.$request->type) }}</span>
                            <div class="text-left"><x-label-pink>{{ config('leavetypes.shortType.'.$request->type) }}</x-label-pink><p class="mt-1 text-xs font-semibold">{{ $request->type }}</p></div>
                        </div>
                    </td>
                    <td class="whitespace-nowrap px-3 py-4"><x-status-cello>{{ $start->format('d.m') }} – {{ $end->format('d.m') }}</x-status-cello></td>
                    <td class="px-3 py-4">
                        <div class="flex justify-center gap-2">
                            <x-button-green type="button" aria-label="Zaakceptuj przykładowy wniosek" class="min-h-11"><i class="fa-solid fa-check" aria-hidden="true"></i></x-button-green>
                            <x-button-red type="button" aria-label="Odrzuć przykładowy wniosek" class="min-h-11"><i class="fa-solid fa-xmark" aria-hidden="true"></i></x-button-red>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </div>

    <ul class="grid gap-3 md:hidden">
        @foreach($demoRequests as $request)
            @php
                $start = \Carbon\Carbon::parse($request->start_date);
                $end = \Carbon\Carbon::parse($request->end_date);
            @endphp
            <li class="rounded-lg border-2 border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-start justify-between gap-3"><x-leave-status>{{ $request->status }}</x-leave-status><x-label-pink>{{ config('leavetypes.shortType.'.$request->type) }}</x-label-pink></div>
                <div class="mt-4"><x-team-user-identity :user="$request->user" :linked="false" /></div>
                <p class="mt-4 text-sm font-semibold">{{ $request->type }}</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $start->format('d.m.Y') }} – {{ $end->format('d.m.Y') }} · {{ $request->working_days }} dni roboczych</p>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <x-button-green type="button" class="min-h-11 justify-center"><i class="fa-solid fa-check mr-2" aria-hidden="true"></i>Akceptuj</x-button-green>
                    <x-button-red type="button" class="min-h-11 justify-center"><i class="fa-solid fa-xmark mr-2" aria-hidden="true"></i>Odrzuć</x-button-red>
                </div>
            </li>
        @endforeach
    </ul>
</div>
