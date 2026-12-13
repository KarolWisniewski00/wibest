<x-app-layout class="flex">
    @include('admin.elements.alerts')
    @if($company)
        <x-sidebar-left><li class="p-2 text-sm text-blue-300">Podgląd zdarzenia RCP.</li></x-sidebar-left>
        <x-main>
            <x-RCP.nav :countEvents="$countEvents" />
            <x-container-content-form>
                <x-button-link-back href="{{ route('rcp.event.index') }}" class="mb-6"><i class="fa-solid fa-chevron-left mr-2" aria-hidden="true"></i>Wróć do zdarzeń</x-button-link-back>
                @include('admin.events.partials.preview')
            </x-container-content-form>
        </x-main>
    @else
        @include('admin.elements.end_config')
    @endif
</x-app-layout>
