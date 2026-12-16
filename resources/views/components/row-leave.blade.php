@props(['leave'])
<tr data-leave-record class="group cursor-pointer snap-center bg-white hover:bg-gray-100 focus-within:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700 dark:focus-within:bg-gray-700 transition-colors border-b border-gray-200 dark:border-gray-700 text-center">
    <td class="min-w-[18rem] px-5 py-4">
        @if($leave->manager->exists)
            <x-team-user-identity :user="$leave->manager" :nowrap="true" profile-label="Profil przełożonego" />
        @else
            <span class="text-gray-500 dark:text-gray-400">{{ $leave->manager->name }}</span>
        @endif
    </td>
    <td class="px-2 py-2 font-semibold text-lg  text-gray-700 dark:text-gray-50">
        <x-leave-status class="status_{{$leave->id}}">
            {{ $leave->status }}
        </x-leave-status>
    </td>
    <td class="px-3 py-2 font-semibold text-xl  text-gray-700 dark:text-gray-50">
        <div class="flex flex-col items-center justify-center h-full w-full">
            <span class="text-lg md:text-xl">
                {{ config('leavetypes.icons.' . $leave->type, '') }}
            </span>
            <x-label-pink class="mt-1">
                {{ config('leavetypes.shortType.' . $leave->type, '') }}
            </x-label-pink>
        </div>
    </td>
    <td class="px-3 py-2 font-semibold text-xl  text-gray-700 dark:text-gray-50">
        <div class="flex flex-col items-center justify-center gap-2 my-auto">
            <x-paragraf-display class="text-xs whitespace-nowrap flex flex-row gap-2">
                @if($leave->days)
                <x-status-cello>
                    {{$leave->days}} dni
                </x-status-cello>
                @if($leave->working_days != 0 || $leave->non_working_days != 0)
                <x-status-orange>
                    {{$leave->working_days}} robocze
                </x-status-orange>
                <x-status-green>
                    {{$leave->non_working_days}} wolne
                </x-status-green>
                @endif
                @endif
            </x-paragraf-display>
            <x-paragraf-display class="text-xs whitespace-nowrap font-semibold w-fit text-start relative">
                {{ $leave->type }}
            </x-paragraf-display>
            <x-leave.system-note :leave="$leave" compact class="max-w-[19rem]" />
        </div>
    </td>
    <td class="px-2 py-2 font-semibold text-lg  text-gray-700 dark:text-gray-50">
        <x-paragraf-display class="text-xs whitespace-nowrap">
            @php
            // Ustawienie polskiego locale dla Carbon
            \Carbon\Carbon::setLocale('pl');

            $startDate = \Carbon\Carbon::createFromFormat('Y-m-d', $leave->start_date);
            $endDate = \Carbon\Carbon::createFromFormat('Y-m-d', $leave->end_date);
            @endphp

            <x-status-cello>
                @if ($startDate->equalTo($endDate))
                {{ $startDate->isoFormat('DD.MM, dddd') }}
                @else
                {{ $startDate->format('d.m') }} - {{ $endDate->format('d.m') }}
                @endif
            </x-status-cello>
        </x-paragraf-display>
    </td>
    <td class="px-3 py-2">
        @if($leave->status == 'zaakceptowane' || $leave->status == 'zrealizowane')
        @if($leave->is_used == true)
        <x-paragraf-display class="text-xs whitespace-nowrap flex flex-col gap-2">
            <x-status-green>
                Zrealizowano
            </x-status-green>
        </x-paragraf-display>
        @endif
        @endif
    </td>
    <td class="px-2 py-2">
        @if($leave->is_used == false)
        <x-button-link-blue href="{{route('leave.single.edit', $leave)}}" class="min-h-[38px]">
            <i class="fa-solid fa-pen-to-square"></i>
        </x-button-link-blue>
        @endif
    </td>
    <td class="px-2 py-2">
        @if($leave->status == 'oczekujące' || $leave->status == 'zaakceptowane')
        @if($leave->is_used == false)
        <x-button-link-red href="{{ route('leave.pending.cancel', $leave)}}" class="min-h-[38px]">
            <i class="fa-solid fa-xmark"></i>
        </x-button-link-red>
        @endif
        @endif
    </td>
    <td class="w-1 px-5 py-4 align-middle">
        <x-leave.details-trigger :leave="$leave" />
        <template data-leave-details><x-leave.details-content :leave="$leave" /></template>
    </td>
</tr>
