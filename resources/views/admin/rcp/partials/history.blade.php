<section data-rcp-preview-section="history" class="space-y-6 border-t border-gray-100 pt-6 dark:border-gray-700">
    <x-RCP.section-heading icon="🕘" subtitle="Aktywność dotycząca sesji" title="Historia zmian" />
    @if($work_session->info)<p class="text-sm text-gray-500 dark:text-gray-400">{{ $work_session->info }}</p>@endif
    @php
        $sources = [
            \App\Models\Event::class.':'.$work_session->event_start_id => 'zdarzenie START',
            \App\Models\Event::class.':'.$work_session->event_stop_id => 'zdarzenie STOP',
            \App\Models\Event::class.':'.$work_session->task_id => 'zadanie',
        ];
    @endphp
    <x-RCP.change-history :record="$work_session" :logs="$logs" :sources="$sources" default-source="sesję RCP" created-label="Utworzono sesję RCP" />
</section>
