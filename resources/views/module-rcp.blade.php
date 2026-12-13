@php
    $faqQuestions = [
        ['Czym jest system RCP?', 'System RCP WIBEST zastępuje papierową listę obecności elektroniczną rejestracją rozpoczęcia i zakończenia pracy. Zebrane godziny tworzą uporządkowaną ewidencję gotową do kontroli i rozliczenia.'],
        ['Czy rejestracja czasu pracy działa z GPS?', 'Tak. WIBEST może zapisać lokalizację rozpoczęcia i zakończenia pracy. Dzięki temu łatwo potwierdzisz obecność na obiekcie, u klienta lub w terenie.'],
        ['Czy pracownik może korzystać z RCP na telefonie?', 'Tak. WIBEST działa w przeglądarce, dlatego pracownik może rejestrować czas na telefonie, tablecie lub komputerze bez instalowania osobnego programu.'],
        ['Czy WIBEST automatycznie rozlicza nadgodziny i pracę nocną?', 'Tak. System porównuje zarejestrowany czas z planem i pomaga wyliczyć normę, nadgodziny oraz godziny nocne.'],
        ['Czy można poprawić błędny wpis czasu pracy?', 'Tak. Pracownik może zgłosić korektę, a uprawniona osoba ją zweryfikować. Historia zmian pozostaje czytelna i dostępna.'],
        ['Czy RCP można przypisać do obiektu lub zlecenia?', 'Tak. Każdą rejestrację można powiązać z obiektem, co ułatwia analizę czasu i kosztów poszczególnych realizacji.'],
    ];
    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(static fn (array $entry) => [
            '@type' => 'Question',
            'name' => $entry[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $entry[1]],
        ], $faqQuestions),
    ];
@endphp
<!doctype html>
<html lang="pl" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moduł RCP – Rejestracja Czasu Pracy z GPS | WIBEST</title>
    <meta name="description" content="System RCP WIBEST to elektroniczna ewidencja czasu pracy z GPS, zegarem START/STOP, monitoringiem zespołu i automatycznym rozliczaniem godzin. Wypróbuj online.">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="author" content="Karol Wiśniewski">
    <meta property="og:locale" content="pl_PL">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="WIBEST">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="Moduł RCP – Rejestracja Czasu Pracy z GPS | WIBEST">
    <meta property="og:description" content="Zastąp papierowe listy obecności. Rejestruj czas pracy, lokalizację i nadgodziny w jednym systemie RCP.">
    <meta property="og:image" content="{{ asset('wibest-og.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Moduł RCP – Rejestracja Czasu Pracy z GPS | WIBEST">
    <meta name="twitter:description" content="Elektroniczna ewidencja czasu pracy dla zespołów stacjonarnych i mobilnych.">
    <link rel="icon" href="{{ asset('wibest_icon_transparent_bg.png') }}" type="image/png">
    <x-public-site-assets />
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "SoftwareApplication",
        "name": "WIBEST Moduł RCP",
        "applicationCategory": "BusinessApplication",
        "operatingSystem": "Web",
        "url": "{{ url()->current() }}",
        "description": "System RCP do elektronicznej ewidencji czasu pracy, rejestracji GPS i automatycznego rozliczania godzin.",
        "offers": {"@type": "Offer", "price": "0", "priceCurrency": "PLN", "description": "Bezpłatny okres próbny"}
    }
    </script>
    <script type="application/ld+json">{!! \Illuminate\Support\Js::encode($faqSchema) !!}</script>
    <style>
        body { font-family: "Lato", sans-serif; }
        h1, h2, h3 { font-family: "Raleway", sans-serif; }
        .rcp-demo, .rcp-demo :is(h2, h3) { font-family: Figtree, ui-sans-serif, system-ui, sans-serif; }
        .system-font { font-family: Figtree, ui-sans-serif, system-ui, sans-serif; }
        .rcp-demo .rcp-sessions-table > div { overflow: visible; }
        [x-cloak] { display: none !important; }
        .text-balance { text-wrap: balance; }
        .rcp-shadow { box-shadow: 0 24px 70px -32px rgba(17, 24, 39, .28); }
        .dark .rcp-shadow { box-shadow: 0 24px 80px -36px rgba(0, 0, 0, .8); }
        .rcp-hero {
            background: radial-gradient(ellipse at 50% 43%, rgb(134 239 172 / .14), transparent 62%);
        }
        .rcp-clock-stage {
            background: linear-gradient(145deg, #f9fafb, #e5e7eb);
        }
        .rcp-clock-stage::before {
            content: "";
            position: absolute;
            inset: .625rem;
            z-index: -1;
            border: 1px solid rgb(107 114 128 / .18);
            border-radius: 1.5rem;
        }
        .rcp-clock-stage::after {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -2;
            border-radius: inherit;
            background-image: radial-gradient(circle, rgb(107 114 128 / .17) 1px, transparent 1px);
            background-size: 15px 15px;
            mask-image: radial-gradient(ellipse at 80% 42%, #000, transparent 75%);
        }
        @media (prefers-color-scheme: dark) {
            .rcp-hero { background: radial-gradient(ellipse at 50% 43%, rgb(134 239 172 / .07), transparent 62%); }
            .rcp-clock-stage { background: radial-gradient(circle at 75% 20%, rgb(134 239 172 / .12), transparent 70%); }
            .rcp-clock-stage::before { border-color: rgb(134 239 172 / .18); }
            .rcp-clock-stage::after { background-image: radial-gradient(circle, rgb(134 239 172 / .25) 1px, transparent 1px); }
        }
        .rcp-clock-shell, .rcp-clock-readout, .rcp-object-summary { container-type: inline-size; }
        .rcp-clock-digits {
            font-size: min(3rem, 17cqi);
            line-height: 1;
            white-space: nowrap;
        }
        @media (min-width: 48rem) {
            .rcp-clock-digits { font-size: min(3.75rem, 17cqi); }
        }
        .rcp-location-preview iframe {
            display: block;
            width: 100%;
            height: clamp(17rem, 33vw, 25rem);
        }
        @container (min-width: 35rem) {
            .rcp-clock-widget { grid-template-columns: minmax(0, 1fr) max-content; }
        }
        .rcp-object-summary [data-object-work-cards] { grid-template-columns: minmax(0, 1fr); }
        .rcp-object-summary [data-object-work-cards] > * { grid-column: auto; }
        @container (min-width: 26rem) {
            .rcp-object-summary [data-object-work-cards] { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            /* The Objects preview emits: total, attention, under, normal, overtime. */
            .rcp-object-summary [data-object-work-cards] > :nth-child(4) { grid-column: span 2; grid-row: 2; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto !important; }
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body class="bg-white text-gray-900 antialiased transition-colors duration-300 dark:bg-gray-900 dark:text-gray-100">
    <a href="#main-content" class="sr-only z-[100] rounded-lg bg-green-300 px-4 py-3 text-gray-950 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Przejdź do treści</a>

    <x-public-header />

    <main id="main-content">
        <section class="rcp-hero" aria-labelledby="rcp-title">
            <div class="mx-auto max-w-[85rem] px-4 py-14 sm:px-8 lg:pb-24 lg:pt-20">
                <div class="mx-auto max-w-4xl text-center">
                    <p class="mb-6 inline-flex items-center gap-2 rounded-full bg-green-100 px-4 py-2 text-sm font-bold text-green-900 dark:bg-green-300/15 dark:text-green-200">
                        <i class="fa-solid fa-clock fa-fw" aria-hidden="true"></i> Moduł RCP WIBEST
                    </p>
                    <h1 id="rcp-title" class="text-balance text-4xl font-black leading-[1.05] tracking-tight text-gray-950 dark:text-white sm:text-6xl lg:text-7xl">Rejestracja czasu pracy <span class="text-green-300">bez papierowych list.</span></h1>
                    <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-gray-600 dark:text-gray-300 sm:text-xl">Jedno kliknięcie pracownika wystarczy, by wiedzieć kto pracuje, gdzie rozpoczął zmianę i ile godzin rozliczyć. Mniej ręcznego liczenia. Więcej pewności.</p>
                    <p class="mt-5 text-sm text-gray-500 dark:text-gray-400">Bez instalacji na komputerze · Dostęp z telefonu · Dane gotowe do raportu</p>
                </div>

                <div class="rcp-clock-stage relative isolate mx-auto mt-6 w-full min-w-0 max-w-2xl rounded-[2rem] border border-gray-300 px-4 py-6 dark:border-green-300/15 sm:mt-8 sm:px-8 sm:py-10">
                    <div class="rcp-clock-shell">
                        @include('module-rcp-demo.clock')
                    </div>
                </div>
            </div>
        </section>

        <section id="jak-dziala" class="mx-auto max-w-[85rem] scroll-mt-20 px-4 py-24 sm:px-8 lg:py-32">
            <div class="mx-auto max-w-3xl text-center">
                <p class="text-sm font-bold uppercase tracking-[.2em] text-green-600 dark:text-green-300">Od startu do rozliczenia</p>
                <h2 class="text-balance mt-4 text-4xl font-black tracking-tight sm:text-5xl">Rejestracja czasu pracy z GPS</h2>
                <p class="mt-6 text-lg leading-8 text-gray-600 dark:text-gray-300">Sprawdź, gdzie pracownik rozpoczął i zakończył zmianę. Obie lokalizacje znajdziesz przy zdarzeniach START i STOP.</p>
            </div>
            <div class="mx-auto mt-10 max-w-6xl lg:mt-14">
                @include('module-rcp-demo.location')
            </div>
        </section>

        <section class="bg-gray-50 py-16 dark:bg-gray-950 dark:text-white sm:py-20 lg:py-24">
            <div class="mx-auto max-w-[85rem] px-4 sm:px-8">
                <div class="grid gap-y-8 lg:grid-cols-[.85fr_1.15fr] lg:items-center lg:gap-x-12 xl:gap-x-20">
                    <div class="max-w-2xl">
                        <p class="text-sm font-bold uppercase tracking-[.2em] text-green-700 dark:text-green-300">Zespół na żywo</p>
                        <h2 class="text-balance mt-4 text-4xl font-black tracking-tight sm:text-5xl">Wiesz, co dzieje się teraz. Bez telefonów kontrolnych.</h2>
                        <p class="mt-5 text-lg leading-8 text-gray-600 dark:text-gray-300">Kierownik od razu widzi obecnych, spóźnienia i osoby poza zmianą. Monitorowanie pracowników w czasie rzeczywistym pomaga szybciej reagować i planować dzień.</p>
                        <ul class="mt-6 space-y-3 text-gray-700 dark:text-gray-200 [&_span]:text-green-700 dark:[&_span]:text-green-300">
                            <li class="flex gap-3"><span aria-hidden="true">✓</span> Aktualny status każdej osoby</li>
                            <li class="flex gap-3"><span aria-hidden="true">✓</span> Miejsce i obiekt rozpoczęcia pracy</li>
                            <li class="flex gap-3"><span aria-hidden="true">✓</span> Sygnał o spóźnieniu lub braku rejestracji</li>
                        </ul>
                    </div>
                    @include('module-rcp-demo.team')
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-[85rem] px-4 py-24 sm:px-8 lg:py-32">
            <div class="grid gap-14 lg:grid-cols-2 lg:items-center">
                @include('module-rcp-demo.summary')
                <div>
                    <p class="text-sm font-bold uppercase tracking-[.2em] text-green-600 dark:text-green-300">Godziny policzone</p>
                    <h2 class="text-balance mt-4 text-4xl font-black tracking-tight sm:text-5xl">Norma, nadgodziny i praca nocna — bez ręcznych formuł.</h2>
                    <p class="mt-6 text-lg leading-8 text-gray-600 dark:text-gray-300">WIBEST porównuje plan z faktycznym czasem pracy i pokazuje różnice. Kadry otrzymują uporządkowane dane, a właściciel szybciej widzi realny koszt pracy.</p>
                    <div class="mt-9 grid gap-6 sm:grid-cols-2"><div><h3 class="font-bold">Mniej pomyłek</h3><p class="mt-2 leading-7 text-gray-600 dark:text-gray-300">System pilnuje reguł rozliczeń, więc nie musisz sprawdzać każdej komórki arkusza.</p></div><div><h3 class="font-bold">Szybsze zamknięcie miesiąca</h3><p class="mt-2 leading-7 text-gray-600 dark:text-gray-300">Kompletne zestawienie jest gotowe do weryfikacji i eksportu.</p></div></div>
                </div>
            </div>
        </section>

        <section class="bg-gray-50 py-24 dark:bg-gray-800/60 lg:py-32">
            <div class="mx-auto max-w-[85rem] px-4 sm:px-8">
                <div class="mx-auto max-w-3xl text-center"><p class="text-sm font-bold uppercase tracking-[.2em] text-green-600 dark:text-green-300">Pełna historia</p><h2 class="text-balance mt-4 text-4xl font-black tracking-tight sm:text-5xl">Każda zmiana zostawia czytelny ślad.</h2><p class="mt-6 text-lg leading-8 text-gray-600 dark:text-gray-300">Pracownik może zgłosić korektę, kierownik ją zatwierdzić, a kadry zawsze widzą, co i kiedy się zmieniło.</p></div>
                @include('module-rcp-demo.history')
            </div>
        </section>

        <section class="mx-auto max-w-[85rem] px-4 py-24 sm:px-8 lg:py-32">
            <div class="grid gap-14 lg:grid-cols-[.9fr_1.1fr] lg:items-center">
                <div><p class="text-sm font-bold uppercase tracking-[.2em] text-green-600 dark:text-green-300">Wszystko się łączy</p><h2 class="text-balance mt-4 text-4xl font-black tracking-tight sm:text-5xl">RCP jest początkiem płynnego procesu, nie osobną wyspą.</h2><p class="mt-6 text-lg leading-8 text-gray-600 dark:text-gray-300">Planing wyznacza oczekiwane godziny. E-wnioski uwzględniają nieobecności. RCP zapisuje wykonanie. Raporty zamieniają dane w decyzje.</p><a href="{{ route('function') }}" class="mt-8 inline-flex min-h-12 items-center gap-2 font-bold text-green-700 hover:text-green-600 focus:outline-none focus:ring-2 focus:ring-green-300 dark:text-green-300">Poznaj wszystkie funkcje WIBEST <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
                <div class="relative grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl bg-gray-950 p-6 text-white sm:translate-y-8"><p class="text-xs font-bold uppercase tracking-widest text-green-300">01 · Planing</p><p class="mt-4 text-2xl font-black">Kto i kiedy ma pracować?</p><p class="mt-3 leading-7 text-gray-300">Grafik daje punkt odniesienia do rozliczenia.</p></div>
                    <div class="rounded-2xl bg-green-300 p-6 text-gray-950"><p class="text-xs font-bold uppercase tracking-widest">02 · RCP</p><p class="mt-4 text-2xl font-black">Co wydarzyło się naprawdę?</p><p class="mt-3 leading-7 text-gray-800">START/STOP zapisuje faktyczny przebieg zmiany.</p></div>
                    <div class="rounded-2xl bg-gray-100 p-6 dark:bg-gray-800 sm:translate-y-8"><p class="text-xs font-bold uppercase tracking-widest text-gray-500">03 · E-wnioski</p><p class="mt-4 text-2xl font-black">Co wymaga akceptacji?</p><p class="mt-3 leading-7 text-gray-600 dark:text-gray-300">Urlopy i korekty trafiają do właściwej osoby.</p></div>
                    <div class="rounded-2xl border border-gray-200 p-6 dark:border-gray-700"><p class="text-xs font-bold uppercase tracking-widest text-gray-500">04 · Raporty</p><p class="mt-4 text-2xl font-black">Co trzeba rozliczyć?</p><p class="mt-3 leading-7 text-gray-600 dark:text-gray-300">Gotowe dane zamykają proces bez przepisywania.</p></div>
                </div>
            </div>
        </section>

        <section class="border-y border-gray-100 py-24 dark:border-gray-800 lg:py-32">
            <div class="mx-auto max-w-[85rem] px-4 sm:px-8"><div class="max-w-3xl"><p class="text-sm font-bold uppercase tracking-[.2em] text-green-600 dark:text-green-300">Jedno narzędzie, trzy perspektywy</p><h2 class="text-balance mt-4 text-4xl font-black tracking-tight sm:text-5xl">Każdy dostaje dokładnie to, czego potrzebuje.</h2></div>
                <div class="mt-14 grid gap-10 md:grid-cols-3">
                    <article><span class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 font-black text-green-800 dark:bg-green-300/15 dark:text-green-200">01</span><h3 class="mt-6 text-2xl font-bold">Właściciel</h3><p class="mt-3 leading-7 text-gray-600 dark:text-gray-300">Widoczność kosztów i czasu pracy bez czekania na koniec miesiąca. Szybsze decyzje o zasobach i rentowności obiektów.</p></article>
                    <article><span class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 font-black text-green-800 dark:bg-green-300/15 dark:text-green-200">02</span><h3 class="mt-6 text-2xl font-bold">Kierownik</h3><p class="mt-3 leading-7 text-gray-600 dark:text-gray-300">Aktualny obraz zespołu, proste zatwierdzanie korekt i mniej telefonów z pytaniem, kto jest już na miejscu.</p></article>
                    <article><span class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 font-black text-green-800 dark:bg-green-300/15 dark:text-green-200">03</span><h3 class="mt-6 text-2xl font-bold">Dział kadr</h3><p class="mt-3 leading-7 text-gray-600 dark:text-gray-300">Spójna elektroniczna ewidencja czasu pracy, kompletna historia zmian i dane gotowe do rozliczenia.</p></article>
                </div>
            </div>
        </section>

        <x-module-page-ending
            faq-title="Najczęstsze pytania o system RCP"
            :questions="$faqQuestions"
            cta-title="Zamień listy obecności na dane, którym możesz ufać."
            cta-description="Uruchom rejestrację czasu pracy w WIBEST i zobacz, jak szybko zespół przechodzi od kliknięcia START do gotowego rozliczenia."
        />
    </main>

    <x-public-footer />

    @livewireScripts
</body>
</html>
