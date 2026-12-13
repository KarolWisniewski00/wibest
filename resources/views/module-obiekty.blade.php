@php
    $title = 'Moduł Obiekty – czas pracy według lokalizacji | WIBEST';
    $description = 'Dodaj miejsca pracy, wyznacz ich obszar na mapie i sprawdź, ile czasu zespół przepracował na każdej realizacji.';
@endphp
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ route('module.obiekty') }}">
    <meta property="og:image" content="{{ asset('wibest_icon.png') }}">
    <link rel="canonical" href="{{ route('module.obiekty') }}">
    <link rel="icon" href="{{ asset('wibest_icon_transparent_bg.png') }}" type="image/png">
    <x-public-site-assets />
    @vite('resources/js/app.js')
    <style>
        body { font-family: Lato, ui-sans-serif, system-ui, sans-serif; }
        h1, h2, h3 { font-family: Raleway, ui-sans-serif, system-ui, sans-serif; }
        .objects-app, .objects-app :is(h2, h3), .objects-button { font-family: Figtree, ui-sans-serif, system-ui, sans-serif; }
    </style>
</head>
<body class="bg-white text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
    <a href="#main-content" class="sr-only z-[100] rounded-lg bg-green-300 px-4 py-3 text-gray-950 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Przejdź do treści</a>

    <x-public-header />

    <main id="main-content" class="scroll-mt-24">
        <section aria-labelledby="objects-title" class="border-b border-gray-100 bg-[radial-gradient(ellipse_at_50%_43%,var(--tw-gradient-stops))] from-green-300/[0.14] to-transparent to-[62%] dark:border-gray-800 dark:from-green-300/[0.07]">
            <div class="mx-auto max-w-[85rem] px-4 pb-14 pt-14 sm:px-8 lg:pb-24 lg:pt-20">
                <div class="mx-auto max-w-4xl text-center">
                    <p class="mb-6 inline-flex items-center gap-2 rounded-full bg-green-100 px-4 py-2 text-sm font-bold text-green-900 dark:bg-green-300/15 dark:text-green-200">
                        <i class="fa-solid fa-cube fa-fw" aria-hidden="true"></i> Moduł Obiekty WIBEST
                    </p>
                    <h1 id="objects-title" class="text-balance text-4xl font-black leading-[1.05] tracking-tight text-gray-950 dark:text-white sm:text-6xl lg:text-7xl">Czas pracy <span class="text-green-300">na każdym obiekcie.</span></h1>
                    <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-gray-600 dark:text-gray-300 sm:text-xl">{{ $description }}</p>
                    <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        <x-button-link-green :href="route('register')" class="objects-button !min-h-11 justify-center !whitespace-normal text-center motion-reduce:transition-none">Wypróbuj WIBEST</x-button-link-green>
                        <x-button-link-neutral href="#jak-dziala" class="objects-button !min-h-11 justify-center gap-2 !whitespace-normal text-center motion-reduce:transition-none">
                            Zobacz, jak działa <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                        </x-button-link-neutral>
                    </div>
                </div>

                <div id="jak-dziala" tabindex="-1" class="mx-auto mt-9 max-w-6xl scroll-mt-24 rounded-[1.75rem] bg-green-50/70 p-[clamp(.375rem,1.2vw,1rem)] shadow-xl shadow-gray-900/10 ring-1 ring-inset ring-green-300/25 focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-600 dark:bg-green-950/15 dark:shadow-black/25 dark:ring-green-300/15 dark:focus-visible:outline-green-300 sm:mt-12">
                    <div class="overflow-hidden rounded-[1.5rem] ring-1 ring-white/90 dark:ring-white/10">
                        @include('module-obiekty-demo.overview')
                    </div>
                </div>
            </div>
        </section>

        <section aria-labelledby="object-gps-title" class="border-b border-gray-100 bg-gray-50 py-16 dark:border-gray-800 dark:bg-gray-800/60 sm:py-24 lg:py-28">
            <div class="mx-auto grid max-w-[85rem] items-center gap-8 px-4 sm:px-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:gap-16">
                <div class="max-w-xl">
                    <h2 id="object-gps-title" class="text-balance text-3xl font-black tracking-tight sm:text-5xl">Sprawdź, gdzie zaczęła i skończyła się praca.</h2>
                    <p class="mt-5 text-lg leading-8 text-gray-600 dark:text-gray-300">Ustaw adres obiektu i promień wokół niego. WIBEST porównuje z tym obszarem punkty GPS zapisane przy rozpoczęciu i zakończeniu sesji RCP.</p>
                    <p class="mt-4 leading-7 text-gray-600 dark:text-gray-300">Gdy WIBEST nie może dopasować sesji do obiektu, na przykład przez brak odczytu GPS, zobaczysz ją w kategorii „Wymaga uwagi”.</p>
                </div>
                @include('module-obiekty-demo.location')
            </div>
        </section>

        <section aria-labelledby="object-report-title" class="mx-auto max-w-[85rem] px-4 py-16 sm:px-8 sm:py-24 lg:py-28">
            <div class="mx-auto max-w-3xl text-center">
                <h2 id="object-report-title" class="text-balance text-3xl font-black tracking-tight sm:text-5xl">Rozlicz godziny na każdej realizacji.</h2>
                <p class="mt-5 text-lg leading-8 text-gray-600 dark:text-gray-300">Wybierz miesiąc i sprawdź, kto pracował na obiekcie oraz ile czasu zarejestrował. W podsumowaniu oddzielnie zobaczysz sesje poniżej normy, w normie, z nadgodzinami i te wymagające uwagi.</p>
            </div>
            <div class="objects-app mx-auto mt-8 max-w-6xl rounded-3xl border border-gray-200 bg-white p-4 shadow-lg shadow-gray-900/5 dark:border-gray-700 dark:bg-gray-800 sm:mt-10 sm:p-6" x-data="{ reportLoading: false }">
                <h3 class="text-lg font-bold">Budowa Parkowa <span class="font-normal text-gray-600 dark:text-gray-300">· listopad 2026</span></h3>
                @include('admin.object.partials.work-cards', [
                    'preview' => true,
                    'stackedCard' => true,
                    'workReport' => ['stats' => [
                        'seconds' => 152 * 3600,
                        'attention' => 1,
                        'attention_seconds' => 2 * 3600,
                        'under' => ['count' => 1, 'seconds' => 6 * 3600],
                        'normal' => ['count' => 17, 'seconds' => 136 * 3600],
                        'overtime' => ['count' => 1, 'seconds' => 10 * 3600],
                    ]],
                ])
            </div>
        </section>

        <x-module-page-ending
            faq-title="Najczęstsze pytania o Obiekty"
            :questions="[
                ['Jakie miejsca mogę dodać jako obiekty?', 'Możesz dodać między innymi budowę, biuro, magazyn albo punkt usługowy. Dla każdego obiektu ustawisz adres, promień, status i przypisanych pracowników.'],
                ['Kiedy sesja RCP zostaje przypisana do obiektu?', 'Oba punkty GPS muszą mieścić się w obszarze, a cała sesja musi przypadać na okres, w którym obiekt był aktywny. W razie nakładania się obszarów system sprawdza przypisanie pracownika.'],
                ['Gdzie sprawdzę sesje wymagające weryfikacji?', 'W widoku Obiektów wybierz okres, a następnie kategorię „Wymaga uwagi”. Możesz też przejść do szczegółów konkretnego obiektu i sprawdzić sesje wybranego pracownika.'],
            ]"
            cta-title="Uporządkuj czas pracy na swoich obiektach."
            cta-description="Połącz miejsca pracy, zespół i godziny z RCP w jednym widoku." />
    </main>

    <x-public-footer />
    @livewireScripts
</body>
</html>
