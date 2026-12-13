@php
    $days = array_keys(\App\Steps\DayWeekStep::DAYS);
    $shortDays = ['Pon', 'Wt', 'Śr', 'Czw', 'Pt', 'Sob', 'Nd'];
@endphp

<fieldset class="mb-6 min-w-0" aria-describedby="fixed-planning-range-help" x-data="{
    anchor: null,
    selectDay(index) {
        const other = this.anchor ?? index;
        this.$wire.$set('state.working_hours_start_day', this.days[Math.min(index, other)], false);
        this.$wire.$set('state.working_hours_stop_day', this.days[Math.max(index, other)], false);
        this.anchor = this.anchor === null ? index : null;
    }
}">
    <legend class="text-sm font-semibold text-gray-900 dark:text-gray-100">Zakres dni pracy</legend>
    <p id="fixed-planning-range-help" class="mb-3 mt-1 min-h-10 text-sm text-gray-600 dark:text-gray-300" role="status"
        x-text="anchor === null
            ? 'Wybierz dwa dni, aby zaznaczyć cały zakres.'
            : 'Wybierz drugi dzień lub przejdź dalej, aby ustawić jeden dzień.'">
        Wybierz dwa dni, aby zaznaczyć cały zakres.
    </p>

    <div class="overflow-x-auto p-1">
        <div class="grid min-w-[15.5rem] grid-cols-7 gap-1 sm:gap-2">
            @foreach ($days as $index => $day)
                <button type="button" aria-label="{{ \Illuminate\Support\Str::ucfirst($day) }}"
                    :aria-pressed="isWorkday({{ $index }})"
                    @click="selectDay({{ $index }})"
                    class="min-h-11 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 sm:text-sm
                        hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-600
                        aria-pressed:border-blue-500 aria-pressed:bg-blue-100 aria-pressed:font-bold aria-pressed:text-blue-900
                        dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus-visible:outline-blue-300
                        dark:aria-pressed:border-blue-300 dark:aria-pressed:bg-blue-300 dark:aria-pressed:text-gray-900
                        dark:aria-pressed:hover:bg-blue-200 dark:aria-pressed:focus-visible:outline-blue-900">
                    {{ $shortDays[$index] }}
                </button>
            @endforeach
        </div>
    </div>
</fieldset>
