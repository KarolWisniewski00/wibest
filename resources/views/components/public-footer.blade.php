@php
    $companyLinks = [
        'pricing' => 'Cennik',
        'blog' => 'Blog',
        'contact' => 'Kontakt',
    ];

    $moduleLinks = [
        'function' => 'Wszystkie funkcje',
        'module.rcp' => 'Rejestracja czasu pracy',
        'module.e-wnioski' => 'Elektroniczne wnioski',
        'module.planning' => 'Planning godzin pracy',
        'module.raporty' => 'Raporty',
        'module.obiekty' => 'Obiekty',
    ];

    $legalLinks = [
        'regulamin' => 'Regulamin',
        'polityka-prywatnosci' => 'Polityka prywatności',
        'polityka-cookies' => 'Polityka cookies',
    ];

    $currentPageUnderline = 'aria-[current=page]:underline aria-[current=page]:decoration-green-300 aria-[current=page]:decoration-2 aria-[current=page]:underline-offset-4';
@endphp

<footer {{ $attributes->class('bg-gray-100 dark:bg-gray-800') }}>
    <div class="mx-auto w-full max-w-[85rem] px-4 py-12 sm:px-8">
        <div class="mb-8 grid gap-6 text-center sm:grid-cols-2 sm:text-left lg:grid-cols-4">
            <div class="sm:col-span-2 lg:col-span-1">
                <p class="text-3xl" style="font-family: Raleway, sans-serif;">
                    Karol Wiśniewski
                    <a href="{{ route('welcome') }}"
                        @if (request()->routeIs('welcome')) aria-current="page" @endif
                        class="rounded-sm text-green-300 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-600 {{ $currentPageUnderline }}">WIBEST</a>
                </p>
                <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">
                    &copy; {{ date('Y') }} Wszelkie prawa zastrzeżone.
                </p>
            </div>

            @foreach (['Firma' => $companyLinks, 'Moduły' => $moduleLinks] as $label => $links)
                <nav aria-label="{{ $label }} w stopce" @class(['sm:text-right', 'lg:col-span-2' => $label === 'Firma'])>
                    <p class="text-xs font-semibold uppercase text-green-700 dark:text-green-300">{{ $label }}</p>
                    <ul class="mt-2 text-sm">
                        @foreach ($links as $name => $title)
                            <li>
                                <a href="{{ route($name) }}"
                                    @if (request()->routeIs($name)) aria-current="page" @endif
                                    class="inline-flex min-h-11 items-center rounded-sm hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-600 aria-[current=page]:font-semibold aria-[current=page]:text-green-700 dark:aria-[current=page]:text-green-300 {{ $currentPageUnderline }}">{{ $title }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>

        <nav aria-label="Dokumenty prawne" class="border-t border-gray-300 pt-4 dark:border-gray-600">
            <ul class="flex flex-col items-center text-sm text-gray-600 sm:flex-row sm:flex-wrap sm:gap-x-4 dark:text-gray-400">
                @foreach ($legalLinks as $slug => $title)
                    <li>
                        <a href="{{ route('blog.show', $slug) }}"
                            @if (request()->routeIs('blog.show') && request()->route('slug') === $slug) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center rounded-sm hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-600 sm:py-8 {{ $currentPageUnderline }}">{{ $title }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>
</footer>
