@if($manager && ($under !== '' || $extra !== '') && $stop && $work_session->status !== 'W trakcie pracy')
    <x-button-link-neutral href="{{ route('rcp.work-session.fix', $work_session) }}" class="w-full max-w-full justify-center text-center !whitespace-normal md:w-auto md:!whitespace-nowrap"><i class="fa-solid fa-hammer mr-2 shrink-0" aria-hidden="true"></i><span>Popraw czas względem planingu</span></x-button-link-neutral>
@endif
@if($manager && $running && $start)
    <details>
        <summary class="cursor-pointer text-sm font-semibold text-green-700 dark:text-green-300">Edytuj godzinę rozpoczęcia</summary>
        <form action="{{ route('rcp.work-session.update.start', $work_session) }}" method="POST" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf @method('PUT')
            <label class="text-sm"><span class="mb-2 block text-gray-500 dark:text-gray-400">Godzina rozpoczęcia</span><input type="time" step="1" name="editing_start_time" value="{{ $start->format('H:i:s') }}" max="{{ now()->format('H:i:s') }}" required class="rounded-xl border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"></label>
            <x-button-green type="submit"><i class="fa-solid fa-floppy-disk mr-2" aria-hidden="true"></i>Zapisz</x-button-green>
        </form>
    </details>
@endif
@if(($running || ($stop && $complete)) && $manager && $employee->working_hours_regular === 'stały planing' && $complete && $work_session->time_in_work === '24:00:00' && $employee->working_hours_from && $employee->working_hours_to && $employee->working_hours_start_day && $employee->working_hours_stop_day)
    <div class="flex flex-wrap gap-3">
        <x-button-link-green href="{{ route('rcp.work-session.start.plus', $work_session) }}">START + {{ $employee->working_hours_custom }}h</x-button-link-green>
        <x-button-link-red href="{{ route('rcp.work-session.stop.minus', $work_session) }}">STOP − {{ $employee->working_hours_custom }}h</x-button-link-red>
    </div>
@elseif(!$running && !$stop)
    <x-button-link-red href="{{ route('rcp.work-session.start.plus.fix', $work_session) }}"><i class="fa-solid fa-clock mr-2" aria-hidden="true"></i>Dodaj zdarzenie STOP</x-button-link-red>
@endif
