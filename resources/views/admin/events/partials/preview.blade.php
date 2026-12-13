@php
    $time = $event->time ? \Carbon\Carbon::parse($event->time)->locale('pl') : null;
    $isTask = $event->event_type === 'task';
    $label = match($event->event_type) { 'start' => 'START', 'stop' => 'STOP', 'task' => 'Zadanie', default => 'Zdarzenie' };
    $source = $isTask ? 'zadanie' : 'zdarzenie '.$label;
    $icon = $isTask ? '🎯' : ($event->event_type === 'start' ? '🟢' : '🔴');
    $background = match($event->event_type) {
        'start' => 'from-green-200 to-emerald-100 dark:from-green-500/20 dark:to-emerald-500/10',
        'stop' => 'from-rose-200 to-red-100 dark:from-rose-500/20 dark:to-red-500/10',
        default => 'from-gray-200 to-gray-100 dark:from-gray-500/20 dark:to-gray-500/10',
    };
    $manager = in_array($role, ['admin', 'menedżer', 'właściciel']);
@endphp
<x-team-info-card>
    <header class="w-full space-y-7">
        <div class="flex flex-col items-start gap-5 lg:flex-row">
            <div class="flex min-w-0 flex-1 items-start gap-5">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br text-2xl {{ $background }}" aria-hidden="true">{{ $icon }}</div>
                <div class="min-w-0">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Zdarzenie {{ $label }} nr {{ $event->id }}</p>
                    <h1 class="mt-1 text-3xl font-semibold tabular-nums tracking-tight">{{ $time?->format('H:i:s') ?? 'Brak godziny' }}</h1>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ $time?->translatedFormat('d.m.Y · l') ?? 'Brak daty' }}</p>
                    @if($event->status)
                        <div class="mt-3 text-sm">@if($event->status === 'zaakceptowane')<x-status-green>{{ $event->status }}</x-status-green>@elseif($event->status === 'odrzucone')<x-status-red>{{ $event->status }}</x-status-red>@else<x-status-yellow>{{ $event->status }}</x-status-yellow>@endif</div>
                    @endif
                </div>
            </div>
            @if($isTask && $manager && $event->note)
                <div class="flex w-full flex-wrap gap-3 lg:ml-auto lg:w-auto lg:justify-end">
                    @if(in_array($event->status, ['oczekujące', 'odrzucone']))<x-button-link-green href="{{ route('rcp.event.accept', $event) }}"><i class="fa-solid fa-check mr-2" aria-hidden="true"></i>Akceptuj</x-button-link-green>@endif
                    @if(in_array($event->status, ['oczekujące', 'zaakceptowane']))<x-button-link-red href="{{ route('rcp.event.reject', $event) }}"><i class="fa-solid fa-xmark mr-2" aria-hidden="true"></i>Odrzuć</x-button-link-red>@endif
                </div>
            @endif
        </div>
        <x-team-user-identity :user="$event->user" :linked="false" profile-label="Pracownik" />
        @if(!$isTask || $event->location)
            <x-RCP.event-preview :event="$event" :label="$label" :flat="true" :show-heading="false" />
        @endif
    </header>
    @if($isTask || $event->note)
        <section class="space-y-6 border-t border-gray-100 pt-6 dark:border-gray-700">
            <x-RCP.section-heading :icon="$isTask ? '🎯' : '📝'" :subtitle="$isTask ? 'Opis wykonanej pracy' : 'Informacje dotyczące zdarzenia'" :title="$isTask ? 'Treść zadania' : 'Notatka'" />
            @if($event->note)<div class="prose max-w-none break-words dark:prose-invert [&_img]:max-w-full">{!! $event->note !!}</div>@else<p class="text-sm text-gray-500 dark:text-gray-400">Brak treści zadania.</p>@endif
        </section>
    @endif
    <section class="space-y-6 border-t border-gray-100 pt-6 dark:border-gray-700">
        <x-RCP.section-heading icon="🕘" subtitle="Aktywność dotycząca zdarzenia" title="Historia zmian" />
        <x-RCP.change-history :record="$event" :logs="$logs" :default-source="$source" :created-label="'Utworzono '.$source" />
    </section>
</x-team-info-card>
