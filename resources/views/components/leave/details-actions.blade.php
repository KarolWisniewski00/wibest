@props(['leave', 'review' => false])
<div data-leave-actions class="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:justify-end [&>*]:w-full lg:[&>*]:w-auto [&_a]:justify-center [&_button]:w-full [&_button]:justify-center lg:[&_button]:w-auto">
    @if(!$leave->is_used)
        @can('update', $leave)
            <x-button-link-blue href="{{ route($review ? 'leave.pending.edit' : 'leave.single.edit', $leave) }}"><i class="fa-solid fa-pen-to-square mr-2" aria-hidden="true"></i>Edytuj</x-button-link-blue>
            @if(in_array($leave->status, ['oczekujące', 'zaakceptowane']))
                <x-button-link-red href="{{ route('leave.pending.cancel', $leave) }}"><i class="fa-solid fa-ban mr-2" aria-hidden="true"></i>Anuluj</x-button-link-red>
            @endif
        @endcan
        @can('approve', $leave)
            @if(in_array($leave->status, ['odblokowane', 'oczekujące', 'odrzucone', 'anulowane']))
                <x-button-link-green href="{{ route('leave.pending.accept', $leave) }}"><i class="fa-solid fa-check mr-2" aria-hidden="true"></i>Akceptuj</x-button-link-green>
            @endif
            @if(in_array($leave->status, ['odblokowane', 'oczekujące', 'zaakceptowane']))
                <x-button-link-red href="{{ route('leave.pending.reject', $leave) }}"><i class="fa-solid fa-xmark mr-2" aria-hidden="true"></i>Odrzuć</x-button-link-red>
            @endif
        @endcan
        @can('delete', $leave)
            <form action="{{ route($review ? 'leave.pending.delete' : 'leave.single.delete', $leave) }}" method="POST" onsubmit="return confirm('Czy na pewno chcesz usunąć ten wniosek?');">
                @csrf
                @method('DELETE')
                <x-button-red type="submit"><i class="fa-solid fa-trash mr-2" aria-hidden="true"></i>Usuń</x-button-red>
            </form>
        @endcan
    @endif
    @can('approve', $leave)
        @if(in_array($leave->status, ['zaakceptowane', 'zrealizowane']))
            <x-button-green type="button" data-leave-toggle-url="{{ route('leave.pending.toggle', $leave) }}" class="disabled:opacity-50"><i class="fa-solid fa-check-double mr-2" aria-hidden="true"></i>{{ $leave->is_used ? 'Cofnij realizację' : 'Zrealizowano' }}</x-button-green>
        @endif
    @endcan
    <p data-leave-action-error role="alert" class="hidden w-full text-sm text-red-700 dark:text-red-300"></p>
</div>
