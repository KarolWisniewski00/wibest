<section data-rcp-preview-section="task" class="space-y-6 border-t border-gray-100 pt-6 dark:border-gray-700">
    <x-RCP.section-heading icon="🎯" subtitle="Opis wykonanej pracy" title="Zadanie" />
    @if($work_session->task)
        <div class="flex flex-wrap items-center gap-4 text-sm">
            <span class="rounded-full px-3 py-1 font-semibold {{ match($work_session->task->status) { 'zaakceptowane' => 'bg-green-300 text-gray-900', 'odrzucone' => 'bg-rose-300 text-gray-900', default => 'bg-yellow-300 text-gray-900' } }}">{{ $work_session->task->status ?: 'Brak statusu' }}</span>
            @if($work_session->task->time)<span class="text-gray-500 dark:text-gray-400">{{ \Carbon\Carbon::parse($work_session->task->time)->format('d.m.Y H:i:s') }}</span>@endif
        </div>
        <div class="prose max-w-none break-words dark:prose-invert [&_img]:max-w-full">{!! $work_session->task->note !!}</div>
        @if($manager && $work_session->task->note)
            <div class="flex flex-wrap gap-3">
                @if(in_array($work_session->task->status, ['oczekujące', 'odrzucone']))<x-button-link-green href="{{ route('rcp.event.accept', $work_session->task) }}"><i class="fa-solid fa-check mr-2" aria-hidden="true"></i>Akceptuj</x-button-link-green>@endif
                @if(in_array($work_session->task->status, ['oczekujące', 'zaakceptowane']))<x-button-link-red href="{{ route('rcp.event.reject', $work_session->task) }}"><i class="fa-solid fa-xmark mr-2" aria-hidden="true"></i>Odrzuć</x-button-link-red>@endif
            </div>
        @endif
    @elseif($employee->overtime_task && $task)
        @include('admin.rcp.partials.task-form')
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400">Brak zadania przypisanego do tej sesji.</p>
    @endif
</section>
