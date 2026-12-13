<div x-data="wibestRcpDay($wire)" class="rounded-3xl bg-white p-4 text-gray-900 sm:p-6 dark:bg-gray-800 dark:text-gray-100">
    <div class="mb-6 flex items-start gap-4">
        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br {{ $singleContext === 'rcp' ? 'from-green-200 to-emerald-100' : 'from-violet-200 to-blue-100' }} text-2xl {{ $singleContext === 'rcp' ? 'dark:from-green-500/20 dark:to-emerald-500/10' : 'dark:from-violet-500/20 dark:to-blue-500/10' }}" aria-hidden="true">📅</div>
        <div><p class="text-sm text-gray-500 dark:text-gray-400">{{ $singleSubtitle }}</p><h2 class="mt-1 text-2xl font-semibold tracking-tight">Dzień i godziny pracy</h2></div>
    </div>
    <dl class="mb-4 grid grid-cols-2 gap-3">
        <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50"><dt class="text-sm text-gray-500 dark:text-gray-400">Od</dt><dd class="mt-1 text-base font-semibold tabular-nums sm:text-xl" x-text="format(start) || 'Wybierz dzień'"></dd></div>
        <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50"><dt class="text-sm text-gray-500 dark:text-gray-400">Do</dt><dd class="mt-1 text-base font-semibold tabular-nums sm:text-xl" x-text="format(end) || 'Wybierz dzień'"></dd></div>
    </dl>
    <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">Wybierz dzień rozpoczęcia. Zmiana nocna kończy się następnego dnia.</p>
    <!-- Start i Stop -->
    <div class="grid grid-cols-1 gap-6 border-t border-gray-100 pt-4 lg:grid-cols-2 lg:gap-8 dark:border-gray-700">
        <div>
            <!-- START -->
            <input
                name="start_time"
                wire:model="state.start_time"
                type="hidden"
                class="" />
            <!--:workSessionId="app()->make(\App\Repositories\WorkSessionRepository::class)->getFirstRcp($this->getState()['user_id'], $this->getState()['date_edit'])->id ?? null"-->
            <livewire:calendar-from-to-auto
                type="first"
                :immediateRange="true"
                :work_session="$singleContext === 'rcp'"
                :work_block="$singleContext === 'work-block'"
                :workBlockId="$this->getState()['work_block_id'] ?? null"
                :workSessionId="$this->getState()['work_session_id'] ?? null"
                calendar="single"
                :startDate="$this->getState()['start_time'] ?? null"
                :endDate="$this->getState()['end_time'] ?? null"
                :currentMonth="isset($this->getState()['start_time']) ? \Carbon\Carbon::parse($this->getState()['start_time'])->startOfMonth()->format('d.m.Y') : session('first')"
                :key="$singleContext.'-day-'.($this->getState()['user_id'] ?? auth()->id()).'-'.($this->getState()['work_session_id'] ?? $this->getState()['work_block_id'] ?? 'new')"
                userId="{{ array_key_exists('user_id', $this->getState()) ? $this->getState()['user_id'] : auth()->user()->id }}" />
        </div>

        <!-- STOP -->
        <div>
            <x-label-form for="start_time_clock" value="⏱️ Wybierz godzinę rozpoczęcia" />
            <div class="relative mb-4 border-gray-300">
                <input
                    type="time"
                    id="start_time_clock"
                    wire:model="state.start_time_clock"
                    wire:change="getTimeAndTypeChecked"
                    required
                    step="1"
                    class="datepicker h-12 w-full appearance-none rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-100 pl-12 pr-4 outline-none  dark:bg-gray-700 dark:text-gray-50" />
                <span
                    id="toggleDatepicker"
                    class="toggleDatepicker absolute inset-y-0 flex h-12 w-12 items-center justify-center text-gray-50">
                    <i class="fa-regular fa-clock"></i>
                </span>
            </div>
            <x-label-form for="end_time_clock" value="⏱️ Wybierz godzinę zakończenia" />
            <div class=" relative mb-4 border-gray-300">
                <input
                    type="time"
                    id="end_time_clock"
                    wire:model="state.end_time_clock"
                    wire:change="getTimeAndTypeChecked"
                    step="1"
                    required
                    class="datepicker h-12 w-full appearance-none rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-100 pl-12 pr-4 outline-none  dark:bg-gray-700 dark:text-gray-50" />
                <span
                    id="toggleDatepicker"
                    class="toggleDatepicker absolute inset-y-0 flex h-12 w-12 items-center justify-center text-gray-50">
                    <i class="fa-regular fa-clock"></i>
                </span>
            </div>
            <x-label-form for="night" value="🌙 Wybierz czy zmiana nocna" />
            <div class="mb-4 bg-white dark:bg-gray-800 border-2 border-gray-200 dark:border-gray-700 rounded-2xl p-5 space-y-6">
                <div class="flex flex-col xl:flex-row xl:items-center gap-4">
                    <div class="flex-1">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Zmiana nocna</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Włącz, jeśli chcesz, aby godzina zakończenia była następnego dnia.
                        </p>
                        <div class="mt-2 text-sm text-gray-500 dark:text-gray-400 flex items-center gap-1">
                            <i class="fa-regular fa-lightbulb text-yellow-400 mr-2"></i>
                            Możliwy zapis tylko jeśli następny dzień jest wolny lub jest zmiana nocna.
                        </div>
                    </div>
                    <label class="inline-flex items-center xl:justify-end xl:w-48">
                        <input type="checkbox" class="sr-only peer"
                            name="night"
                            wire:change="getTimeAndTypeChecked"
                            wire:model="state.night">
                        <div class="relative w-11 h-6 bg-gray-200 rounded-full peer dark:bg-gray-700
                        peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full
                        peer-checked:after:border-white
                        after:content-[''] after:absolute after:top-0.5 after:start-[2px] after:bg-white
                        after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all
                        peer-checked:bg-green-300 dark:peer-checked:bg-green-300 cursor-pointer"></div>
                    </label>
                </div>
            </div>
        </div>
    </div>
</div>
