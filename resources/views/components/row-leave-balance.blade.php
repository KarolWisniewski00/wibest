@props(['leave'])
<tr class="snap-center bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 text-center">
    <td class="min-w-[18rem] px-5 py-4">
        @if($leave->user->exists)
            <x-team-user-identity :user="$leave->user" :nowrap="true" />
        @else
            <span class="text-gray-500 dark:text-gray-400">{{ $leave->user->name }}</span>
        @endif
    </td>
    <td class="px-3 py-2 font-semibold text-xl  text-gray-700 dark:text-gray-50  min-w-[200px]">
        <div class="flex flex-col items-center justify-center gap-2 my-auto">
            <x-paragraf-display class="text-xs whitespace-nowrap flex flex-row gap-2">
                <x-status-cello>
                    {{$leave->year}}
                </x-status-cello>
            </x-paragraf-display>
        </div>
    </td>
    <td class="px-3 py-2 font-semibold text-xl  text-gray-700 dark:text-gray-50  min-w-[200px]">
        <div class="flex flex-col items-center justify-center gap-2 my-auto">
            <x-paragraf-display class="text-xs whitespace-nowrap flex flex-row gap-2">
                <x-status-gray>
                    {{ $leave->base_days }}
                </x-status-gray>
            </x-paragraf-display>
        </div>
    </td>
    <td class="px-3 py-2 font-semibold text-xl  text-gray-700 dark:text-gray-50  min-w-[200px]">
        <div class="flex flex-col items-center justify-center gap-2 my-auto">
            <x-paragraf-display class="text-xs whitespace-nowrap flex flex-row gap-2">
                <x-status-gray>
                    {{ $leave->carried_over }}
                </x-status-gray>
            </x-paragraf-display>
        </div>
    </td>
    <td class="px-3 py-2 font-semibold text-xl  text-gray-700 dark:text-gray-50  min-w-[200px]">
        <div class="flex flex-col items-center justify-center gap-2 my-auto">
            <x-paragraf-display class="text-xs whitespace-nowrap flex flex-row gap-2">
                <x-status-orange>
                    {{ $leave->used_days }}
                </x-status-orange>
            </x-paragraf-display>
        </div>
    </td>
    <td class="px-3 py-2 font-semibold text-xl  text-gray-700 dark:text-gray-50  min-w-[200px]">
        <div class="flex flex-col items-center justify-center gap-2 my-auto">
            <x-paragraf-display class="text-xs whitespace-nowrap flex flex-row gap-2">
                <x-status-gray>
                    {{ ($leave->carried_over + $leave->base_days) - $leave->used_days }}
                </x-status-gray>
            </x-paragraf-display>
        </div>
    </td>
    <td class="px-3 py-2  min-w-[200px]">
        <x-button-link-blue href="{{ route('leave.balance.edit', $leave) }}" class="min-h-[38px]">
            <i class="fa-solid fa-pen-to-square"></i>
        </x-button-link-blue>
    </td>
</tr>