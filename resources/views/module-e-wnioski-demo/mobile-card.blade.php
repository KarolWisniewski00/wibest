<div class="system-font mx-auto w-full max-w-[22rem] rounded-[2.4rem] border-[9px] border-gray-900 bg-gray-900 p-1 shadow-2xl shadow-gray-900/25">
    <div class="overflow-hidden rounded-[1.75rem] bg-gray-100 text-gray-900 dark:bg-gray-900 dark:text-gray-100">
        <div class="flex h-7 items-center justify-center bg-gray-900"><span class="h-1.5 w-16 rounded-full bg-gray-700"></span></div>
        <div class="flex h-16 items-center bg-white px-5 shadow dark:bg-gray-800"><span class="text-lg font-semibold text-green-300">WIBEST</span></div>
        <div class="p-3">
            <ul x-data="{ status: 'oczekujące' }" class="grid w-full gap-y-4" id="demo-mobile-list">
                <x-card-leave :leave="$mobileLeave" :show-details="false">
                    <x-slot:status>
                        <div role="status">
                            <div x-show="status === 'oczekujące'"><x-leave-status class="!text-yellow-300">oczekujące</x-leave-status></div>
                            <div x-cloak x-show="status === 'zaakceptowane'"><x-leave-status class="!text-green-300">zaakceptowane</x-leave-status></div>
                            <div x-cloak x-show="status === 'odrzucone'"><x-leave-status class="!text-red-300">odrzucone</x-leave-status></div>
                        </div>
                    </x-slot:status>
                    <x-slot:actions>
                        <x-button-green type="button" x-on:click="status = 'zaakceptowane'" class="min-h-[38px]" aria-label="Akceptuj wniosek"><i class="fa-solid fa-check" aria-hidden="true"></i></x-button-green>
                        <x-button-red type="button" x-on:click="status = 'odrzucone'" class="min-h-[38px]" aria-label="Odrzuć wniosek"><i class="fa-solid fa-xmark" aria-hidden="true"></i></x-button-red>
                    </x-slot:actions>
                </x-card-leave>
            </ul>
        </div>
    </div>
</div>
