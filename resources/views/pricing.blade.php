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
    <title>Cennik WIBEST – Ewidencja czasu pracy i system RCP</title>

    <meta name="description"
        content="Poznaj WIBEST – prosty program do ewidencji czasu pracy i RCP dla firm. Sprawdź możliwości systemu oraz aktualny cennik ewidencji czasu pracy online.">

    <meta name="keywords"
        content="WIBEST, o WIBEST, ewidencja czasu pracy, program do ewidencji czasu pracy, RCP, RCP online, system RCP, cennik RCP, cennik ewidencji czasu pracy, program RCP cena, ewidencja czasu pracy cena">

    <!-- Open Graph -->
    <meta property="og:site_name"
        content="WIBEST – Ewidencja czasu pracy i RCP">

    <meta property="og:type"
        content="website">

    <meta property="og:url"
        content="{{ route('pricing') }}">

    <meta property="og:title"
        content="Cennik WIBEST – Ewidencja czasu pracy i system RCP">

    <meta property="og:description"
        content="Poznaj WIBEST – program do ewidencji czasu pracy i RCP dla firm. Sprawdź możliwości systemu oraz aktualny cennik.">

    <meta property="og:image"
        content="{{ asset('wibest_icon_transparent_bg.png') }}">

    <meta property="og:image:alt"
        content="WIBEST – ewidencja czasu pracy i RCP">

    <!-- Twitter -->
    <meta name="twitter:title"
        content="Cennik WIBEST – Ewidencja czasu pracy i system RCP">

    <meta name="twitter:description"
        content="Poznaj WIBEST – program do ewidencji czasu pracy i RCP dla firm. Sprawdź możliwości systemu oraz aktualny cennik.">

    <meta name="twitter:image"
        content="{{ asset('wibest_icon_transparent_bg.png') }}">

    <meta name="twitter:image:alt"
        content="WIBEST – ewidencja czasu pracy i RCP">

    <!-- Canonical -->
    <link rel="canonical"
        href="{{ route('pricing') }}">

    <!-- ICON -->
    <link rel="icon"
        href="{{ asset('wibest_icon_transparent_bg.png') }}"
        type="image/png">

    <x-public-site-assets />

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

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
    <x-public-page-hero label="Cennik WIBEST" title="Cennik" accent="i usługi" :compact="true"
        description="Sprawdź, ile kosztuje korzystanie z WIBEST i jakie dodatkowe usługi oferujemy firmom." />

    <section class="bg-white pb-8 dark:bg-gray-900 lg:pb-24">
        <div class="mx-auto max-w-[85rem] px-4 sm:px-8">
            <!-- CENTER: PRICING -->
            <div class="flex flex-col justify-between gap-8 lg:gap-12">

                <div
                    class="relative appearance-none rounded-lg shadow border border-gray-100 dark:border-gray-700 bg-gray-100 p-4 lg:p-8 outline-none dark:bg-gray-800 dark:text-gray-50">

                    <!-- BADGE -->
                    <div
                        class="absolute -top-3 right-6 bg-green-300 text-gray-900 text-xs font-bold px-3 py-1 rounded-full">
                        WIBEST RCP
                    </div>
                    <!-- HEADER -->
                    <div class="flex items-start justify-between gap-4">

                        <div>
                            <p class="text-xs uppercase tracking-[0.25em] text-gray-500 dark:text-gray-400 mb-4">
                                WIBEST RCP
                            </p>

                            <h3 class="text-3xl font-black text-gray-900 dark:text-white leading-tight">
                                Cena
                            </h3>
                        </div>

                        <div
                            class="shrink-0 hidden sm:flex w-14 h-14 rounded-2xl items-center justify-center bg-gradient-to-br from-green-200 to-emerald-100 dark:from-green-500/20 dark:to-emerald-500/10 text-green-700 dark:text-green-300">
                            <i class="fa-solid fa-dollar-sign text-2xl"></i>
                        </div>

                    </div>
                    <!-- PRICE WRAPPER -->
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">

                        <!-- LEFT: PRICE -->
                        <div class="text-left space-y-3">

                            <h3 class="text-5xl font-black leading-none">
                                <span class="text-red-600 dark:text-red-400 line-through text-3xl mr-2">
                                    25 zł
                                </span>

                                <span class="text-green-300 dark:text-green-300">
                                    10 zł
                                </span>

                                <span class="text-lg font-medium text-gray-500 dark:text-gray-400">
                                    / użytkownik / miesiąc
                                </span>
                            </h3>

                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Promocja obowiązuje do odwołania.
                            </p>

                        </div>

                        <!-- RIGHT: SMS -->
                        <div class="text-left lg:text-right space-y-3 lg:ml-auto">

                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                SMS (wg zużycia):
                            </div>

                            <div class="text-base font-semibold">
                                <span class="text-red-600 dark:text-red-400 line-through mr-2">
                                    50 gr / SMS
                                </span>

                                <span class="text-green-300 dark:text-green-300">
                                    20 gr / SMS
                                </span>
                            </div>

                        </div>

                    </div>


                    <!-- TRUST -->
                    <div class="mt-8 grid grid-cols-2 md:grid-cols-3 gap-6 text-sm text-gray-400">
                        <div>⏱️ Ewidencja czasu pracy</div>
                        <div>📅 Planing</div>
                        <div>📋 Wnioski</div>
                        <div>📊 Raporty PDF</div>
                        <div>🔒 Bezpieczne dane</div>
                        <div>📱 Powiadomienia SMS</div>
                        <div>📍 Lokalizacje</div>
                    </div>
                </div>
                <!-- LEFT: SERVICES -->
                <div class="flex flex-col lg:flex-row gap-8 lg:gap-12">

                    <!-- SERVICE 1 -->
                    <div
                        class=" appearance-none rounded-lg shadow border border-gray-100 dark:border-gray-700 bg-gray-100 p-4 lg:p-8 outline-none dark:bg-gray-800 dark:text-gray-50">

                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center 
                        bg-gradient-to-br from-green-200 to-emerald-100 
                        dark:from-green-500/20 dark:to-emerald-500/10 
                        text-green-700 dark:text-green-300 mb-4">
                            <i class="fa-solid fa-clock text-2xl"></i>
                        </div>

                        <h3 class="text-xl font-black text-gray-900 dark:text-white mb-2">
                            WIBEST RCP
                        </h3>

                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-6">
                            System ewidencji czasu pracy, e-wniosków, grafików i raportów dla firm.
                        </p>
                    </div>

                    <!-- SERVICE 2 -->
                    <div
                        class=" appearance-none rounded-lg shadow border border-gray-100 dark:border-gray-700 bg-gray-100 p-4 lg:p-8 outline-none dark:bg-gray-800 dark:text-gray-50">

                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center 
                        bg-gradient-to-br from-green-200 to-emerald-100 
                        dark:from-green-500/20 dark:to-emerald-500/10 
                        text-green-700 dark:text-green-300 mb-4">
                            <i class="fa-solid fa-globe text-2xl"></i>
                        </div>

                        <h3 class="text-xl font-black text-gray-900 dark:text-white mb-2">
                            Tworzenie stron www
                        </h3>

                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-6">
                            Nowoczesne strony internetowe, landing page i systemy sprzedażowe.
                        </p>
                    </div>

                    <!-- SERVICE 3 -->
                    <div
                        class=" appearance-none rounded-lg shadow border border-gray-100 dark:border-gray-700 bg-gray-100 p-4 lg:p-8 outline-none dark:bg-gray-800 dark:text-gray-50">

                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center 
                        bg-gradient-to-br from-green-200 to-emerald-100 
                        dark:from-green-500/20 dark:to-emerald-500/10 
                        text-green-700 dark:text-green-300 mb-4">
                            <i class="fa-solid fa-code text-2xl"></i>
                        </div>

                        <h3 class="text-xl font-black text-gray-900 dark:text-white mb-2">
                            Tworzenie aplikacji
                        </h3>

                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-6">
                            Dedykowane aplikacje webowe i systemy szyte pod potrzeby biznesu.
                        </p>
                    </div>

                    <!-- SERVICE 4 -->
                    <div
                        class=" appearance-none rounded-lg shadow border border-gray-100 dark:border-gray-700 bg-gray-100 p-4 lg:p-8 outline-none dark:bg-gray-800 dark:text-gray-50">

                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center 
                        bg-gradient-to-br from-green-200 to-emerald-100 
                        dark:from-green-500/20 dark:to-emerald-500/10 
                        text-green-700 dark:text-green-300 mb-4">
                            <i class="fa-solid fa-screwdriver-wrench text-2xl"></i>
                        </div>

                        <h3 class="text-xl font-black text-gray-900 dark:text-white mb-2">
                            Serwis i wsparcie
                        </h3>

                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-6">
                            Aktualizacje, rozwój systemów oraz stała pomoc techniczna.
                        </p>
                    </div>

                </div>
                <div
                    class="relative appearance-none rounded-lg shadow border border-gray-100 dark:border-gray-700 bg-gray-100 p-4 lg:p-8 outline-none dark:bg-gray-800 dark:text-gray-50">

                    <div class="relative">

                        <p class="text-xs uppercase tracking-[0.25em] text-green-300 dark:text-green-300 mb-4">
                            Współpraca
                        </p>

                        <h3 class="text-3xl font-black text-gray-900 dark:text-white leading-tight">
                            Masz pomysł na projekt?
                        </h3>

                        <p class="max-w-2xl text-gray-600 dark:text-gray-300 mb-4 leading-7">
                            Stwórzmy nowoczesny system,
                            który będzie rozwijał Twój biznes
                            i wyróżni Twoją markę na rynku.
                        </p>

                        <div class="flex flex-col gap-4">
                            <a href="tel:451670344"
                                class="w-full lg:w-fit justify-center text-lg min-h-[34px] whitespace-nowrap inline-flex items-center px-4 py-2 bg-green-300 text-gray-900 dark:bg-green-300 border border-transparent rounded-lg font-semibold dark:text-gray-900 uppercase tracking-widest hover:bg-green-200 dark:hover:bg-green-400 transition">
                                <i class="fa-solid fa-paper-plane mr-2"></i>
                                Skontaktuj się
                            </a>
                        </div>

                    </div>

                </div>
            </div>

        </div>
    </section>
    <x-public-footer class="mt-8 lg:mt-24" />
    @livewireScripts
</body>

</html>
