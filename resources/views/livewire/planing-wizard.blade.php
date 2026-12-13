<div x-data="{
    days: @js($days),
    get startDay() {
        return this.days.indexOf(this.$wire.state.working_hours_start_day);
    },
    get endDay() {
        return this.days.indexOf(this.$wire.state.working_hours_stop_day);
    },
    get hasRange() {
        return this.startDay >= 0 && this.endDay >= this.startDay;
    },
    isWorkday(index) {
        return this.hasRange && index >= this.startDay && index <= this.endDay;
    },
    get workHours() {
        const { working_hours_from: from, working_hours_to: to } = this.$wire.state;
        return from && to
            ? [from, to].map(time => time.replace(/^0(?=\d:)/, '')).join(' - ')
            : 'Ustaw godziny';
    }
}">
    @teleport('#fixed-planning-preview')
        <section class="rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900"
            aria-labelledby="fixed-planning-preview-title">
            <h2 id="fixed-planning-preview-title" class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                Podgląd tygodnia
            </h2>
            <ul class="mt-2 divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($days as $index => $day)
                    <li class="flex items-center justify-between gap-2 py-2 text-sm text-gray-700 dark:text-gray-300">
                        <span>{{ \Illuminate\Support\Str::ucfirst($day) }}</span>
                        <span class="shrink-0 whitespace-nowrap tabular-nums"
                            :class="isWorkday({{ $index }})
                                ? 'px-2 py-0.5 mt-1 rounded-full text-[0.6rem] font-bold bg-blue-300 text-gray-900 uppercase tracking-widest'
                                : 'px-2 py-1 text-xs text-gray-500 dark:text-gray-400'"
                            x-text="hasRange ? (isWorkday({{ $index }}) ? workHours : 'Wolne') : '—'"></span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endteleport

    <form wire:submit="save">
        @include('livewire-wizard::steps-header')
        <x-errors class="mb-4 border-red-300 bg-gray-800 text-red-300" />

        <div wire:key="fixed-planning-step-{{ $activeStep }}">
            {{ $this->getCurrentStep() }}
        </div>

        @include('livewire-wizard::steps-footer')
    </form>
</div>
