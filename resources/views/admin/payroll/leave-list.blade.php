@php
    $leaveItems = collect($leaves);
@endphp

<div class="mt-4">
    <x-list :items="$leaveItems" emptyMessage="Brak zaakceptowanych / zrealizowanych wniosków.">
        @foreach($leaveItems as $leave)
            @php
                $startDate = \Carbon\Carbon::parse($leave['start'])->locale('pl');
                $endDate = \Carbon\Carbon::parse($leave['end'])->locale('pl');
            @endphp
            <li data-leave-record class="group">
                <div class="inline-flex h-full w-full items-center justify-between rounded-lg border-2 border-gray-200 bg-white p-4 text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                    <div class="flex w-full flex-col gap-4">
                        <div class="flex w-full items-center justify-between gap-3">
                            <x-leave-status>{{ $leave['status'] }}</x-leave-status>
                            <span class="text-sm text-gray-500 dark:text-gray-400">#{{ $leave['id'] }}</span>
                        </div>
                        <x-paragraf-display class="text-xs whitespace-nowrap">
                            <x-status-cello>
                                {{ $startDate->equalTo($endDate) ? $startDate->isoFormat('DD.MM, dddd') : $startDate->format('d.m').' - '.$endDate->format('d.m') }}
                            </x-status-cello>
                        </x-paragraf-display>
                        <div class="flex w-fit flex-row items-start justify-start gap-2">
                            <div class="flex h-full w-full flex-col items-center justify-center">
                                <span class="text-lg md:text-xl">{{ config('leavetypes.icons.'.$leave['type'], '') }}</span>
                                <x-label-pink class="mt-1">{{ config('leavetypes.shortType.'.$leave['type'], '') }}</x-label-pink>
                            </div>
                            <div class="my-auto flex flex-col items-center justify-center gap-2">
                                @if(($leave['days'] ?? null) !== null)
                                    <x-paragraf-display class="flex flex-row gap-2 text-xs whitespace-nowrap">
                                        <x-status-cello>{{ $leave['days'] }} dni</x-status-cello>
                                        @if(($leave['working_days'] ?? 0) != 0 || ($leave['non_working_days'] ?? 0) != 0)
                                            <x-status-orange>{{ $leave['working_days'] }} robocze</x-status-orange>
                                            <x-status-green>{{ $leave['non_working_days'] }} wolne</x-status-green>
                                        @endif
                                    </x-paragraf-display>
                                @endif
                                <x-paragraf-display class="relative w-fit text-start text-xs font-semibold whitespace-nowrap">{{ $leave['type'] }}</x-paragraf-display>
                            </div>
                        </div>
                        <div class="flex items-center justify-start gap-2 font-semibold uppercase tracking-widest text-gray-600 dark:text-gray-300">
                            <x-user-photo :user="$user" />
                            <x-user-name :user="$user" />
                        </div>
                    </div>
                </div>
            </li>
        @endforeach
    </x-list>

    <x-table :separated-header="true" :headers="['Pracownik', 'Status', 'Ikona', 'Wniosek', 'Kiedy']" :items="$leaveItems" :checkBox="false" emptyMessage="Brak zaakceptowanych / zrealizowanych wniosków.">
        @foreach($leaveItems as $leave)
            @php
                $startDate = \Carbon\Carbon::parse($leave['start'])->locale('pl');
                $endDate = \Carbon\Carbon::parse($leave['end'])->locale('pl');
            @endphp
            <tr data-leave-record class="group bg-white text-center transition-colors hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700">
                <td class="min-w-[18rem] px-5 py-4"><x-team-user-identity :user="$user" :nowrap="true" /></td>
                <td class="px-2 py-2 text-lg font-semibold text-gray-700 dark:text-gray-50"><x-leave-status>{{ $leave['status'] }}</x-leave-status></td>
                <td class="px-3 py-2 text-xl font-semibold text-gray-700 dark:text-gray-50">
                    <div class="flex h-full w-full flex-col items-center justify-center">
                        <span class="text-lg md:text-xl">{{ config('leavetypes.icons.'.$leave['type'], '') }}</span>
                        <x-label-pink class="mt-1">{{ config('leavetypes.shortType.'.$leave['type'], '') }}</x-label-pink>
                    </div>
                </td>
                <td class="px-3 py-2 text-xl font-semibold text-gray-700 dark:text-gray-50">
                    <div class="my-auto flex flex-col items-center justify-center gap-2">
                        @if(($leave['days'] ?? null) !== null)
                            <x-paragraf-display class="flex flex-row gap-2 text-xs whitespace-nowrap">
                                <x-status-cello>{{ $leave['days'] }} dni</x-status-cello>
                                @if(($leave['working_days'] ?? 0) != 0 || ($leave['non_working_days'] ?? 0) != 0)
                                    <x-status-orange>{{ $leave['working_days'] }} robocze</x-status-orange>
                                    <x-status-green>{{ $leave['non_working_days'] }} wolne</x-status-green>
                                @endif
                            </x-paragraf-display>
                        @endif
                        <x-paragraf-display class="relative w-fit text-start text-xs font-semibold whitespace-nowrap">{{ $leave['type'] }}</x-paragraf-display>
                    </div>
                </td>
                <td class="px-2 py-2 text-lg font-semibold text-gray-700 dark:text-gray-50">
                    <x-paragraf-display class="text-xs whitespace-nowrap"><x-status-cello>{{ $startDate->equalTo($endDate) ? $startDate->isoFormat('DD.MM, dddd') : $startDate->format('d.m').' - '.$endDate->format('d.m') }}</x-status-cello></x-paragraf-display>
                </td>
            </tr>
        @endforeach
    </x-table>
</div>
