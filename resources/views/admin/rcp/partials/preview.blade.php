@php
    $employee = $work_session->user;
    $start = $work_session->eventStart ? \Carbon\Carbon::parse($work_session->eventStart->time) : null;
    $stop = $work_session->eventStop ? \Carbon\Carbon::parse($work_session->eventStop->time) : null;
    $complete = $work_session->status === 'Praca zakończona';
    $running = $work_session->status === 'W trakcie pracy' && !$stop;
    $valid = $start && (($running && !$stop) || ($complete && $stop && $stop->gte($start)));
    $night = $start && $stop && !$start->isSameDay($stop);
    $manager = in_array($role, ['admin', 'menedżer', 'właściciel']);
    $details ??= app(\App\Services\WorkSessionClassification::class)->details($work_session);
    $category = ['under' => 'Brak normy', 'normal' => 'Norma', 'overtime' => 'Nadgodziny'][$details['category']] ?? null;
    $tone = match($details['category']) { 'under' => 'bg-green-300/20 text-green-800 dark:text-green-300', 'normal' => 'bg-green-300 text-green-900', 'overtime' => 'bg-indigo-300 text-indigo-950', default => 'bg-yellow-300 text-gray-900' };
    $duration = fn ($seconds) => \App\Services\Objects\ObjectWorkReport::duration(abs($seconds));
    $difference = $details['daySeconds'] - $details['planned'];
@endphp
<x-team-info-card>
    @include('admin.rcp.partials.overview')
    @if(!$valid || $work_session->auto_stopped_at || $work_session->time_in_work === '24:00:00' || ($employee->overtime_task && $task && !$work_session->task_id))
        <div data-rcp-preview-section="warning" role="status" class="space-y-2 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 dark:bg-amber-900/20 dark:text-amber-200">
            @if(!$valid)<p>⚠️ Nieprawidłowa sesja. Sprawdź zdarzenia START i STOP.</p>@endif
            @if($work_session->auto_stopped_at)
                <p>⚠️ Zegar zamknięto automatycznie po {{ \App\Services\WorkClockAutoStop::HOURS }} godzinach.</p>
            @elseif($work_session->time_in_work === '24:00:00')
                <p>⚠️ Zapisany czas pracy osiągnął dawny limit 24 godzin.</p>
            @endif
            @if($employee->overtime_task && $task && !$work_session->task_id)<p>⚠️ Brak wymaganego zadania.</p>@endif
        </div>
    @endif
    <section data-rcp-preview-section="note" class="space-y-6 border-t border-gray-100 pt-6 dark:border-gray-700">
        <div class="flex flex-wrap items-start justify-between gap-5"><x-RCP.section-heading icon="📝" subtitle="Informacje dotyczące tej sesji" title="Notatka" />
            @if($work_session->notes)<x-button-link-blue href="{{ route('rcp.work-session.edit.note', $work_session) }}"><i class="fa-solid fa-pen-to-square mr-2" aria-hidden="true"></i>Edytuj notatkę</x-button-link-blue>@else<x-button-link-green href="{{ route('rcp.work-session.create.note', $work_session) }}"><i class="fa-solid fa-plus mr-2" aria-hidden="true"></i>Dodaj notatkę</x-button-link-green>@endif
        </div>
        @if($work_session->notes)<div class="prose max-w-none break-words dark:prose-invert [&_img]:max-w-full">{!! $work_session->notes !!}</div>@else<p class="text-sm text-gray-500 dark:text-gray-400">Brak notatki do tej sesji.</p>@endif
    </section>
    @if($employee->overtime_task && ($task || $work_session->task))
        @include('admin.rcp.partials.task')
    @endif
    @include('admin.rcp.partials.history')
</x-team-info-card>
