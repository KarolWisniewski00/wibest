@php
    $saturdayHoliday = $container->isSaturdayHoliday();
    $holiday = $saturdayHoliday ? $container->holiday() : null;
    $submissionBlock = $container->submissionBlock();
@endphp

@if($saturdayHoliday)
    <x-leave.saturday-holiday-card :holiday="$holiday" :form="true" class="mb-4" />
@endif

@if($submissionBlock)
    <p role="status" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-950 dark:border-amber-400/40 dark:bg-amber-950/40 dark:text-amber-100">
        <i class="fa-solid fa-lock mr-1" aria-hidden="true"></i> {{ $submissionBlock }}
    </p>
@elseif(!$container->submissionLocked())
    @include('livewire.partials.range-date-panel', [
        'rangeContext' => 'leave',
        'rangeSubtitle' => 'Termin e-wniosku',
        'rangeMulti' => false,
        'rangeUserId' => $this->getState()['user_id'] ?? auth()->id(),
        'fixedMonth' => $holiday?->format('Y-m'),
    ])
@endif
