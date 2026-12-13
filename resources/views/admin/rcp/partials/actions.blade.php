<div class="flex flex-wrap gap-3 lg:justify-end">
    @if($manager)
        @if($complete)
            <x-button-link-blue href="{{ route('rcp.work-session.edit', $work_session) }}"><i class="fa-solid fa-pen-to-square mr-2" aria-hidden="true"></i>Edytuj</x-button-link-blue>
        @endif
        @if($running)
            <x-button-link-red href="{{ route('rcp.work-session.stop', $work_session) }}"><i class="fa-solid fa-stop mr-2" aria-hidden="true"></i>Zakończ pracę</x-button-link-red>
        @endif
        <form action="{{ route('rcp.work-session.delete', $work_session) }}" method="POST" onsubmit="return confirm('Czy na pewno chcesz usunąć tę sesję RCP?');">
            @csrf @method('DELETE')
            <x-button-red type="submit"><i class="fa-solid fa-trash mr-2" aria-hidden="true"></i>Usuń</x-button-red>
        </form>
    @endif
</div>
