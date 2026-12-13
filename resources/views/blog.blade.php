<!doctype html>
<html lang="pl">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="robots" content="index, follow, max-image-preview:large">
    <meta name="twitter:card" content="summary">

    <meta property="og:locale" content="pl_PL">

    <meta name="author" content="Karol Wiśniewski">

    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <!-- SEO -->
    <title>Blog WIBEST – Ewidencja czasu pracy, RCP i HR</title>

    <meta name="description"
        content="Blog WIBEST – praktyczne informacje o ewidencji czasu pracy, RCP, nadgodzinach, urlopach i zarządzaniu czasem pracy pracowników.">

    <meta name="keywords"
        content="ewidencja czasu pracy, ewidencja czasu pracy pracowników, RCP, RCP online, rejestracja czasu pracy, rejestracja czasu pracy online, program do ewidencji czasu pracy, nadgodziny, czas pracy pracowników, urlopy pracowników, zarządzanie czasem pracy">

    <!-- Open Graph -->
    <meta property="og:site_name" content="WIBEST – Ewidencja czasu pracy i RCP">

    <meta property="og:type" content="website">

    <meta property="og:url" content="https://wibest.pl/blog">

    <meta property="og:title" content="Blog WIBEST – Ewidencja czasu pracy, RCP i HR">

    <meta property="og:description"
        content="Praktyczne informacje o ewidencji czasu pracy, RCP, nadgodzinach, urlopach i zarządzaniu czasem pracy pracowników.">

    <meta property="og:image" content="{{ asset('wibest_icon_transparent_bg.png') }}">

    <meta property="og:image:alt" content="WIBEST – blog o ewidencji czasu pracy i RCP">

    <!-- Twitter -->
    <meta name="twitter:title" content="Blog WIBEST – Ewidencja czasu pracy, RCP i HR">

    <meta name="twitter:description"
        content="Praktyczne informacje o ewidencji czasu pracy, RCP, nadgodzinach, urlopach i zarządzaniu czasem pracy pracowników.">

    <meta name="twitter:image" content="{{ asset('wibest_icon_transparent_bg.png') }}">

    <meta name="twitter:image:alt" content="WIBEST – blog o ewidencji czasu pracy i RCP">

    <!-- Canonical -->
    <link rel="canonical" href="https://wibest.pl/blog">

    <!-- ICON -->
    <link rel="icon" href="{{ asset('wibest_icon_transparent_bg.png') }}" type="image/png">

    <x-public-site-assets />

    <!-- jQuery -->
    <script defer src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    @vite('resources/js/blog.js')

    <style>
        * {
            font-family: "Lato", sans-serif;
        }

        .system-font {
            font-family: Figtree, ui-sans-serif, system-ui, sans-serif,
                "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol",
                "Noto Color Emoji" !important;
        }
    </style>

</head>

<body class="bg-white text-gray-900 dark:bg-gray-900 dark:text-gray-100 transition-colors duration-500">
    <x-public-header />
    <x-public-page-hero label="Blog WIBEST" title="Blog i" accent="aktualności" tone="pink" :compact="true"
        description="Poradniki, aktualizacje systemu i praktyczne wskazówki, które pomagają usprawnić codzienną pracę." />

    <main class="mx-auto max-w-[85rem] px-4 pb-14 sm:px-8 lg:pb-24">
        @php
            $fieldClass = 'mt-2 min-h-11 w-full rounded-lg border-gray-300 bg-white text-gray-900 placeholder:text-gray-500 focus:border-pink-600 focus:ring-pink-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-400 dark:focus:border-pink-400 dark:focus:ring-pink-400';
        @endphp

        <form id="blog-filters" action="{{ route('blog') }}#blog-results" method="get" role="search" aria-label="Wyszukiwarka wpisów"
            class="grid gap-4 rounded-2xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800 min-[375px]:grid-cols-2 sm:p-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)]">
            <div class="min-w-0 min-[375px]:col-span-2 sm:col-span-1">
                <label for="blog-search" class="block text-sm font-bold">Szukaj wpisów</label>
                <div class="relative">
                    <span class="pointer-events-none absolute bottom-0 left-4 flex h-11 items-center text-gray-500 dark:text-gray-400" aria-hidden="true">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input id="blog-search" name="q" type="search" value="{{ $search }}" maxlength="120"
                        placeholder="Tytuł lub fraza z opisu" class="{{ $fieldClass }} pl-11 pr-10">
                    <span id="blog-search-spinner" class="pointer-events-none absolute bottom-3.5 right-4 text-pink-700 dark:text-pink-300" hidden aria-hidden="true">
                        <span class="block size-4 rounded-full border-2 border-current border-r-transparent motion-safe:animate-spin"></span>
                    </span>
                </div>
            </div>

            <div class="min-w-0 min-[375px]:col-span-2 sm:col-span-1">
                <label for="blog-type" class="block text-sm font-bold">Typ wpisu</label>
                <select id="blog-type" name="type" class="{{ $fieldClass }}">
                    <option value="">Wszystkie typy</option>
                    @foreach ($types as $option)
                        <option value="{{ $option }}" @selected($type === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-0">
                <label for="blog-period" class="block text-sm font-bold">Data dodania</label>
                <select id="blog-period" name="period" class="{{ $fieldClass }}">
                    <option value="">Dowolna data</option>
                    <option value="month" @selected($period === 'month')>Ostatnie 30 dni</option>
                    <option value="year" @selected($period === 'year')>Ostatni rok</option>
                </select>
            </div>

            <div class="min-w-0">
                <label for="blog-sort" class="block text-sm font-bold">Sortuj</label>
                <select id="blog-sort" name="sort" class="{{ $fieldClass }}">
                    <option value="">Od najnowszych</option>
                    <option value="oldest" @selected($sort === 'oldest')>Od najstarszych</option>
                </select>
            </div>
        </form>

        <section id="blog-results" aria-labelledby="blog-results-title" class="mt-8 scroll-mt-24 sm:mt-10">
            <p id="blog-results-status" class="sr-only" role="status"></p>
            <div id="blog-results-error" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-900 dark:border-red-400/30 dark:bg-red-400/10 dark:text-red-100" hidden>
                <p role="alert">Nie udało się wczytać wpisów.</p>
                <button id="blog-results-retry" type="button" class="min-h-11 rounded text-sm font-bold underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2">Spróbuj ponownie</button>
            </div>
            <div class="relative">
                <div id="blog-results-content" aria-busy="false">
                    @include('blog.results')
                </div>
                <div id="blog-results-loader" class="absolute inset-0 overflow-hidden bg-white dark:bg-gray-900" aria-hidden="true" hidden>
                    <div class="mb-5 mt-1 h-8 w-40 rounded bg-gray-200 motion-safe:animate-pulse dark:bg-gray-700"></div>
                    <div class="grid gap-5 md:grid-cols-2 lg:gap-7">
                        @for ($placeholder = 0; $placeholder < 2; $placeholder++)
                            <div class="space-y-4 rounded-2xl border border-gray-200 bg-gray-50 p-5 motion-safe:animate-pulse dark:border-gray-700 dark:bg-gray-800 sm:p-7">
                                <div class="h-6 w-24 rounded-full bg-gray-200 dark:bg-gray-700"></div>
                                <div class="h-8 w-3/4 rounded bg-gray-200 dark:bg-gray-700"></div>
                                <div class="h-4 w-full rounded bg-gray-200 dark:bg-gray-700"></div>
                                <div class="h-4 w-2/3 rounded bg-gray-200 dark:bg-gray-700"></div>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        </section>
    </main>
    <x-public-footer class="mt-8 lg:mt-24" />

    @livewireScripts
</body>

</html>
