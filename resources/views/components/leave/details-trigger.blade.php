@props(['leave', 'withLabel' => false])
<button type="button" data-open-leave aria-haspopup="dialog" aria-controls="leave-details-modal"
    aria-label="Otwórz szczegóły wniosku nr {{ $leave->id }}" title="Szczegóły wniosku"
    class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center gap-2 rounded-xl px-3 text-sm font-medium text-gray-700 transition-colors group-hover:bg-gray-200 group-focus-within:bg-gray-200 hover:bg-gray-200 hover:text-gray-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gray-500 focus-visible:ring-offset-2 dark:text-gray-300 dark:group-hover:bg-gray-600 dark:group-focus-within:bg-gray-600 dark:hover:bg-gray-600 dark:hover:text-gray-100 dark:focus-visible:ring-gray-300 dark:focus-visible:ring-offset-gray-800">
    @if($withLabel)<span>Szczegóły</span>@endif
    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
</button>
