<x-app-layout class="flex">
    @include('admin.elements.alerts')
    @if ($company)
    <x-sidebar-left>
        <li id="fixed-planning-preview"></li>
    </x-sidebar-left>

    <!--MAIN-->
    <x-main>
        <x-setting.nav />

        <!--CONTENT-->
        <x-container-content-form>
            <!--POWRÓT-->
            <x-button-link-back href="{{ route('setting.user', $user) }}" class="text-lg mb-4">
                <i class="fa-solid fa-chevron-left mr-2"></i>Wróć
            </x-button-link-back>
            <!--POWRÓT-->

            <x-header-form>
                <span>📋</span> Edytuj planing użytkownika
            </x-header-form>

            <livewire:planing-wizard userId="{{$user->id}}" routeBack="setting.user.show" />

        </x-container-content-form>
        <!--CONTENT-->
    </x-main>
    <!--MAIN-->
    @else
    @include('admin.elements.end_config')
    @endif
</x-app-layout>
