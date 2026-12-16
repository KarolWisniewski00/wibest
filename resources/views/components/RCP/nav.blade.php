<!--NAV-->
@props(['countEvents' => 0])

<div {{ $attributes->class('px-2 sm:px-4 h-14 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700') }}>
    <nav class="flex gap-x-2 sm:gap-x-8 h-full" aria-label="Nawigacja RCP">
        @if($role == 'admin' || $role == 'właściciel')
        <x-nav-link class="h-full text-center"
            href="{{ route('rcp.work-session.index') }}"
            :active="Str::startsWith(request()->path(), 'dashboard/rcp/work-session')">
            RCP
        </x-nav-link>
        <x-nav-link class="h-full text-center"
            href="{{ route('rcp.event.index') }}"
            :active="Str::startsWith(request()->path(), 'dashboard/rcp/event')">
            Zdarzenia
            @if($countEvents > 0 || $attributes->has('data-rcp-nav'))
            <div @if($attributes->has('data-rcp-nav')) data-rcp-task-count @endif
                @if($countEvents <= 0) hidden @endif class="ml-2 relative items-center justify-center size-6 {{ $countEvents > 0 ? 'flex' : 'hidden' }}">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-300 opacity-75"></span>

                <div data-rcp-task-value class="relative inline-flex size-6 rounded-full bg-rose-300 text-gray-900 dark:bg-rose-300 flex items-center justify-center text-[11px] font-semibold">
                    {{ $countEvents}}
                </div>
            </div>
            @endif
        </x-nav-link>
        <x-nav-link class="h-full text-center"
            href="{{ route('rcp.location.index') }}"
            :active="Str::startsWith(request()->path(), 'dashboard/rcp/location')">
            Mapa
        </x-nav-link>
        @else
        @if(request()->routeIs('rcp.work-session.calendar.user'))
        <x-nav-link class="h-full text-center"
            href="{{ route('rcp.work-session.index') }}"
            :active="request()->routeIs('rcp.work-session.index')">
            Lista
        </x-nav-link>
        @else
        <x-nav-link class="h-full text-center"
            href="{{ route('rcp.work-session.index') }}"
            :active="Str::startsWith(request()->path(), 'dashboard/rcp/work-session')">
            Lista
        </x-nav-link>
        @endif
        <x-nav-link class="h-full text-center"
            href="{{ route('rcp.work-session.calendar.user') }}"
            :active="Str::startsWith(request()->path(), 'dashboard/rcp/work-session/calendar')">
            Kalendarz
        </x-nav-link>
        @endif
        @if($role == 'admin' || $role == 'właściciel' || $role == 'kierownik')
        <x-nav-link class="h-full text-center"
            href="{{ route('object.dashboard') }}"
            :active="request()->routeIs('object.*')">
            Obiekty
        </x-nav-link>
        @endif
    </nav>
</div>
<!--NAV-->
