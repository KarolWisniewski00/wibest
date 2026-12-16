@php($fixedMonth = $fixedMonth ?? null)
<div @if($fixedMonth) wire:key="saturday-holiday-range-{{ $fixedMonth }}-{{ $rangeUserId }}" @endif
    x-data="wibestLeaveRange(@js($this->getState()['start_time'] ?? null), @js($this->getState()['end_time'] ?? null), $wire, @js($rangeContext === 'leave' ? ($this->getState()['type'] ?? '') : null), undefined, @js((bool) $fixedMonth))">
    <div class="rounded-3xl bg-white p-4 text-gray-900 sm:p-6 dark:bg-gray-800 dark:text-gray-100">
    <div class="mb-6 flex items-start gap-4">
        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br {{ $rangeContext === 'leave' ? 'from-pink-200 to-rose-100' : 'from-green-200 to-emerald-100' }} text-2xl {{ $rangeContext === 'leave' ? 'dark:from-pink-500/20 dark:to-rose-500/10' : 'dark:from-green-500/20 dark:to-emerald-500/10' }}" aria-hidden="true">📅</div>
        <div class="min-w-0"><p class="text-sm text-gray-500 dark:text-gray-400">{{ $rangeSubtitle }}</p><h2 class="mt-1 text-2xl font-semibold tracking-tight">{{ $fixedMonth ? 'Wybierz dzień wolny' : 'Wybierz zakres dat' }}</h2></div>
    </div>
    @if($fixedMonth)
    <p class="mb-4 rounded-2xl bg-gray-50 p-4 text-sm font-medium dark:bg-gray-900/50" aria-live="polite"
        x-text="start ? 'Wybrany dzień: ' + format(start) : 'Wskaż jeden dzień w kalendarzu.'"></p>
    @else
    <dl class="mb-4 grid grid-cols-2 gap-3">
        <div class="rounded-2xl border border-transparent bg-gray-50 p-4 dark:bg-gray-900/50" x-bind:class="start && !end ? '!border-green-300' : ''"><dt class="text-sm text-gray-500 dark:text-gray-400">Od</dt><dd class="mt-1 text-base font-semibold tabular-nums sm:text-xl" x-text="format(start) || 'Wybierz datę'"></dd></div>
        <div class="rounded-2xl border border-transparent bg-gray-50 p-4 dark:bg-gray-900/50" x-bind:class="start && !end ? '!border-green-300' : ''"><dt class="text-sm text-gray-500 dark:text-gray-400">Do</dt><dd class="mt-1 text-base font-semibold tabular-nums sm:text-xl" x-text="format(end) || 'Wybierz datę'"></dd></div>
    </dl>
    <p class="mb-6 text-sm text-gray-500 dark:text-gray-400" aria-live="polite" x-text="end ? 'Zakres dat wybrany. Kliknij dzień, aby rozpocząć nowy wybór.' : (start ? 'Wybierz ostatni dzień zakresu.' : 'Wybierz pierwszy i ostatni dzień zakresu.')"></p>
    @endif
    <!-- Start i Stop -->
    <div @class([
        'grid grid-cols-1 gap-6 border-t border-gray-100 pt-4 dark:border-gray-700',
        'lg:grid-cols-2 lg:gap-8' => !$fixedMonth,
    ])>
        <div class="">
            <!-- START -->
            <input
                name="start_time"
                wire:model="state.start_time"
                type="hidden"
                class="" />
            <livewire:calendar-from-to-auto
                type="first"
                :immediateRange="true"
                :startDate="$this->getState()['start_time'] ?? null"
                :endDate="$this->getState()['end_time'] ?? null"
                :currentMonth="session('first')"
                :fixedMonth="$fixedMonth"
                :leaveId="$this->getState()['leave_id'] ?? null"
                :leave="$rangeContext === 'leave'"
                :work_session="$rangeContext === 'rcp'"
                :work_block="$rangeContext === 'work-block'"
                :multi="$rangeMulti"
                :userId="$rangeUserId"
                :key="$rangeContext.'-range-first-'.$rangeUserId.'-'.($rangeMulti ? 'multi' : 'single').'-'.($this->getState()['leave_id'] ?? 'new').'-'.$fixedMonth" />
        </div>

        <!-- STOP -->
        @unless($fixedMonth)
        <div class="">
            <input
                type="hidden"
                wire:model="state.end_time"
                name="end_time"
                class="">
            <livewire:calendar-from-to-auto
                type="second"
                :immediateRange="true"
                :startDate="$this->getState()['start_time'] ?? null"
                :endDate="$this->getState()['end_time'] ?? null"
                :currentMonth="session('second')"
                :leaveId="$this->getState()['leave_id'] ?? null"
                :leave="$rangeContext === 'leave'"
                :work_session="$rangeContext === 'rcp'"
                :work_block="$rangeContext === 'work-block'"
                :multi="$rangeMulti"
                :userId="$rangeUserId"
                :key="$rangeContext.'-range-second-'.$rangeUserId.'-'.($rangeMulti ? 'multi' : 'single').'-'.($this->getState()['leave_id'] ?? 'new')" />
        </div>
        @endunless
    </div>
    <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2 border-t border-gray-100 pt-4 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
        <span class="inline-flex items-center gap-2"><span class="h-3 w-3 rounded bg-green-300" aria-hidden="true"></span>Wybrany zakres</span>
        <span class="inline-flex items-center gap-2"><span class="h-3 w-3 rounded bg-pink-300" aria-hidden="true"></span>E-wniosek</span>
        @if($rangeContext === 'work-block')
        <span class="inline-flex items-center gap-2"><span class="h-3 w-3 rounded bg-violet-300" aria-hidden="true"></span>Grafik pracy</span>
        @else
        <span class="inline-flex items-center gap-2"><span aria-hidden="true">⏱️</span>{{ $rangeContext === 'rcp' ? 'Sesja RCP' : 'RCP · dzień zajęty' }}</span>
        @endif
        <span class="inline-flex items-center gap-2"><span class="h-3 w-3 rounded bg-rose-300" aria-hidden="true"></span>Święto</span>
    </div>
    </div>
</div>
