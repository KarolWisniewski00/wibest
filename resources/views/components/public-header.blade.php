@props(['fixedOnMobile' => false])

@php
    $functionGroups = [
        'Szybka informacja' => ['function' => ['Wszystkie funkcje', null]],
        'Szczegółowe informacje' => [
            'module.rcp' => ['Moduł RCP', 'fa-clock'],
            'module.e-wnioski' => ['Moduł e-Wnioski', 'fa-inbox'],
            'module.planning' => ['Moduł Planning', 'fa-calendar-days'],
            'module.raporty' => ['Moduł Raporty', 'fa-chart-line'],
            'module.obiekty' => ['Moduł Obiekty', 'fa-cube'],
        ],
    ];
    $siteLinks = [
        'pricing' => ['Cennik', 'fa-tags', 'pricing'],
        'blog' => ['Blog', 'fa-blog', 'blog.*'],
        'contact' => ['Kontakt', 'fa-phone', 'contact'],
    ];
    $functionsActive = request()->routeIs('module.*', 'function');
@endphp

<header x-data="{ open: false, mobileFunctionsOpen: false }"
    @click.outside="open = mobileFunctionsOpen = false"
    @focusout="if (!$el.contains($event.relatedTarget)) open = mobileFunctionsOpen = false"
    @keydown.escape="if (open) { open = mobileFunctionsOpen = false; $refs.mobileToggle.focus() }"
    @class([
        'top-0 z-50 flex flex-col items-center justify-center bg-white shadow dark:bg-gray-800',
        'fixed inset-x-0 md:sticky' => $fixedOnMobile,
        'sticky' => !$fixedOnMobile,
    ])>
    <div class="flex h-20 w-full max-w-[85rem] items-center justify-between gap-3 px-4 sm:px-8 md:grid md:grid-cols-[1fr_auto_1fr]">
        <div class="flex items-center justify-start">
            <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center rounded-sm text-xl font-semibold text-green-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-600"
                style='font-family: "Raleway", sans-serif;'>WIBEST</a>
        </div>

        <nav aria-label="Główna nawigacja" class="hidden items-center gap-6 text-sm font-semibold md:flex">
            <x-nav-link class="h-20 min-w-8 justify-center text-nowrap" href="{{ route('welcome') }}"
                :active="request()->routeIs('welcome')" :aria-current="request()->routeIs('welcome') ? 'page' : null"
                aria-label="Strona główna">
                <i class="fa-solid fa-house fa-fw" aria-hidden="true"></i>
            </x-nav-link>
            <div class="relative" x-data="{ functionsOpen: false }"
                @click.outside="functionsOpen = false"
                @focusout="if (!$el.contains($event.relatedTarget)) functionsOpen = false"
                @keydown.escape.stop="if (functionsOpen) { functionsOpen = false; $refs.functionsToggle.focus() }">
                <button type="button" x-ref="functionsToggle" aria-controls="desktop-module-links"
                    aria-expanded="false" :aria-expanded="functionsOpen" disabled :disabled="false"
                    @click="functionsOpen = !functionsOpen"
                    @class([
                        'inline-flex h-20 items-center gap-2 text-nowrap border-b-2 px-1 pt-1 text-sm font-medium leading-5 transition duration-150 ease-in-out focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-green-600 motion-reduce:transition-none',
                        'border-green-300 text-gray-900 dark:text-gray-100' => $functionsActive,
                        'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:border-gray-700 dark:hover:text-gray-300' => !$functionsActive,
                    ])>
                    <i class="fa-solid fa-rocket fa-fw" aria-hidden="true"></i>
                    Funkcje
                    <span class="inline-flex text-xs motion-safe:transition-transform motion-safe:duration-200" :class="{ 'rotate-180': functionsOpen }" aria-hidden="true">
                        <i class="fa-solid fa-chevron-down fa-fw"></i>
                    </span>
                </button>
                <div id="desktop-module-links" x-cloak x-show="functionsOpen" :inert="!functionsOpen"
                    x-transition:enter="motion-safe:transition motion-safe:duration-200 ease-out"
                    x-transition:enter-start="motion-safe:-translate-y-2 motion-safe:opacity-0"
                    x-transition:enter-end="motion-safe:translate-y-0 motion-safe:opacity-100"
                    x-transition:leave="motion-safe:transition motion-safe:duration-150 ease-in"
                    x-transition:leave-start="motion-safe:translate-y-0 motion-safe:opacity-100"
                    x-transition:leave-end="motion-safe:-translate-y-2 motion-safe:opacity-0"
                    class="absolute left-0 top-full min-w-56 divide-y divide-gray-200 rounded-b-lg border border-gray-200 bg-white shadow-lg dark:divide-gray-700 dark:border-gray-700 dark:bg-gray-800">
                    @foreach ($functionGroups as $group => $links)
                        <div role="group" aria-label="{{ $group }}" class="py-2">
                            <p aria-hidden="true" class="px-4 pb-1 text-xs font-semibold text-gray-600 dark:text-gray-300">{{ $group }}</p>
                            @foreach ($links as $name => [$label, $icon])
                                <x-dropdown-link :href="route($name)" :aria-current="request()->routeIs($name) ? 'page' : null"
                                    class="!flex min-h-11 items-center text-nowrap border-l-4 border-transparent hover:border-green-200 hover:!bg-green-50 dark:hover:border-green-800 dark:hover:!bg-green-900/30 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-green-600 aria-[current=page]:!border-green-400 aria-[current=page]:bg-green-50 aria-[current=page]:font-semibold aria-[current=page]:text-green-800 dark:aria-[current=page]:!border-green-400 dark:aria-[current=page]:bg-green-900/50 dark:aria-[current=page]:text-green-300">
                                    @if ($icon)<i class="fa-solid {{ $icon }} fa-fw mr-2" aria-hidden="true"></i>@endif
                                    {{ $label }}
                                </x-dropdown-link>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
            @foreach ($siteLinks as $name => [$label, $icon, $routePattern])
                <x-nav-link class="h-20 text-nowrap" :href="route($name)" :active="request()->routeIs($name, $routePattern)"
                    :aria-current="request()->routeIs($name) ? 'page' : null">
                    <i class="fa-solid {{ $icon }} fa-fw mr-2" aria-hidden="true"></i>{{ $label }}
                </x-nav-link>
            @endforeach
        </nav>

        <div class="flex items-center justify-end gap-2 sm:gap-3">
            <x-button-link-green :href="route('login')" class="!min-h-11 justify-center font-sans text-xs lg:text-lg">
                <i class="fa-solid fa-arrow-right-to-bracket fa-fw mr-2" aria-hidden="true"></i>Logowanie
            </x-button-link-green>
            <button type="button" x-ref="mobileToggle" aria-label="Menu" aria-controls="public-mobile-menu"
                aria-expanded="false" :aria-expanded="open" disabled :disabled="false"
                @click="open = !open; mobileFunctionsOpen = false"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md p-2 text-gray-500 hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-600 md:hidden dark:text-gray-400 dark:hover:bg-gray-900">
                <span x-show="!open" aria-hidden="true"><i class="fa-solid fa-bars fa-fw text-xl"></i></span>
                <span x-cloak x-show="open" aria-hidden="true"><i class="fa-solid fa-xmark fa-fw text-xl"></i></span>
            </button>
        </div>
    </div>

    <nav id="public-mobile-menu" x-cloak x-show="open" aria-label="Nawigacja mobilna"
        class="w-full max-h-[calc(100dvh-5rem)] space-y-1 overflow-y-auto overscroll-contain pb-3 pt-2 md:hidden">
        <x-responsive-nav-link class="!flex min-h-11 items-center justify-center" href="{{ route('welcome') }}"
            :active="request()->routeIs('welcome')" :aria-current="request()->routeIs('welcome') ? 'page' : null">
            <i class="fa-solid fa-house fa-fw mr-2" aria-hidden="true"></i>Strona główna
        </x-responsive-nav-link>
        <div @keydown.escape="if (mobileFunctionsOpen) { $event.stopPropagation(); mobileFunctionsOpen = false; $refs.mobileFunctionsToggle.focus() }">
            <button type="button" x-ref="mobileFunctionsToggle" aria-controls="mobile-module-links"
                aria-expanded="false" :aria-expanded="mobileFunctionsOpen" @click="mobileFunctionsOpen = !mobileFunctionsOpen"
                @class([
                    'relative flex min-h-11 w-full items-center justify-center border-l-4 px-11 py-2 font-medium focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-green-600',
                    'border-green-400 bg-green-50 text-green-700 dark:border-green-600 dark:bg-green-900/50 dark:text-green-300' => $functionsActive,
                    'border-transparent text-gray-600 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-700' => !$functionsActive,
                ])>
                <i class="fa-solid fa-rocket fa-fw mr-2" aria-hidden="true"></i>Funkcje
                <span class="absolute right-4 top-1/2 inline-flex -translate-y-1/2 text-xs motion-safe:transition-transform motion-safe:duration-200"
                    :class="{ 'rotate-180': mobileFunctionsOpen }" aria-hidden="true">
                    <i class="fa-solid fa-chevron-down fa-fw"></i>
                </span>
            </button>
            <div id="mobile-module-links" x-cloak :inert="!mobileFunctionsOpen"
                :class="mobileFunctionsOpen ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                class="grid bg-gray-50 motion-safe:transition-[grid-template-rows,opacity] motion-safe:duration-200 motion-safe:ease-out dark:bg-gray-900/40">
                <div class="min-h-0 divide-y divide-gray-200 overflow-hidden dark:divide-gray-700">
                    @foreach ($functionGroups as $group => $links)
                        <div role="group" aria-label="{{ $group }}" class="py-2">
                            <p aria-hidden="true" class="px-4 pb-1 text-center text-xs font-semibold text-gray-600 dark:text-gray-300">{{ $group }}</p>
                            @foreach ($links as $name => [$label, $icon])
                                <x-responsive-nav-link :href="route($name)" :active="request()->routeIs($name)"
                                    :aria-current="request()->routeIs($name) ? 'page' : null"
                                    class="!flex min-h-11 items-center justify-center">
                                    @if ($icon)<i class="fa-solid {{ $icon }} fa-fw mr-2" aria-hidden="true"></i>@endif
                                    {{ $label }}
                                </x-responsive-nav-link>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @foreach ($siteLinks as $name => [$label, $icon, $routePattern])
            <x-responsive-nav-link class="!flex min-h-11 items-center justify-center" :href="route($name)"
                :active="request()->routeIs($name, $routePattern)" :aria-current="request()->routeIs($name) ? 'page' : null">
                <i class="fa-solid {{ $icon }} fa-fw mr-2" aria-hidden="true"></i>{{ $label }}
            </x-responsive-nav-link>
        @endforeach
    </nav>
</header>
