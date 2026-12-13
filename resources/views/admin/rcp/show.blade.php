<x-app-layout class="flex">
    @include('admin.elements.alerts')
    @if($company)
        <x-sidebar-left><li class="p-2 text-sm text-blue-300">Podgląd sesji pracy RCP.</li></x-sidebar-left>
        <x-main clip-without-scroll>
            <x-RCP.nav :countEvents="$countEvents" class="sticky top-20 z-30" />
            <x-container-content-form>
                <x-button-link-back href="{{ route('rcp.work-session.index') }}" class="mb-6"><i class="fa-solid fa-chevron-left mr-2" aria-hidden="true"></i>Wróć do RCP</x-button-link-back>
                @include('admin.rcp.partials.preview')
            </x-container-content-form>
        </x-main>
    @else
        @include('admin.elements.end_config')
    @endif
</x-app-layout>
