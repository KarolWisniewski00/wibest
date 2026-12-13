@include('livewire.partials.range-date-panel', [
    'rangeContext' => 'leave',
    'rangeSubtitle' => 'Termin e-wniosku',
    'rangeMulti' => false,
    'rangeUserId' => $this->getState()['user_id'] ?? auth()->id(),
])
