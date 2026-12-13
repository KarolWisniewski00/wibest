@php
    $title = 'Ewidencja czasu pracy, lista obecności i wynagrodzenia | WIBEST';
    $description = 'Zobacz, jak WIBEST zbiera godziny z RCP i pomaga rozliczyć wynagrodzenie. Pobierz przykładową ewidencję, raport obecności i pasek wypłaty w PDF.';
    $period = \App\View\ReportsDemo::period(\App\View\ReportsDemo::DEFAULT_MONTH);
    [$days, $users] = \App\View\ReportsDemo::reports($period);
    $recordDownloadName = 'Ewidencja czasu pracy.pdf';
    $payrollEmployee = $users->first();
    $rangeLabel = $days->first()->day.'–'.$days->last()->translatedFormat('j F Y');
    $payrollExample = [
        'amounts' => ['cash' => 600000, 'net' => 442043, 'noncash' => 0],
        'employer_cost' => 722880,
    ];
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
    <meta property="og:url" content="{{ route('module.raporty') }}">
    <meta property="og:image" content="{{ asset('wibest_icon.png') }}">
    <link rel="canonical" href="{{ route('module.raporty') }}">
    <link rel="icon" href="{{ asset('wibest_icon_transparent_bg.png') }}" type="image/png">
    <x-public-site-assets />
    <style>
        body { font-family: Lato, ui-sans-serif, system-ui, sans-serif; }
        h1, h2, h3 { font-family: Raleway, ui-sans-serif, system-ui, sans-serif; }
        h1, h2 { text-wrap: balance; }
        .reports-app, .reports-button, .planning-system { font-family: Figtree, ui-sans-serif, system-ui, sans-serif; }
        .reports-scroll { overflow-x: auto; }
        .reports-scroll:focus-visible { outline: 2px solid #16a34a; outline-offset: -2px; }
        .reports-presence :is(th, td):first-child, .reports-record :is(th, td):first-child { min-width: 13.5rem; left: 0; }
        .reports-presence th.date-column { min-width: 8rem; }
        .reports-presence tbody td:not(:first-child) > div { height: auto; min-height: 8.25rem; padding: .5rem; }
        .reports-presence tbody td:not(:first-child) > div > .h-full { height: auto; }
        .reports-presence tbody td:not(:first-child) > div * { color: #1f2937; }
        .reports-presence tbody td:not(:first-child) > div .tracking-widest { letter-spacing: .05em; }
        .reports-record :is(th, td):not(:first-child) { min-width: 8.25rem; }
        @media (max-width: 639px) {
            .reports-presence :is(th, td):first-child, .reports-record :is(th, td):first-child { min-width: 9.5rem; }
            .reports-scroll td:first-child > div { gap: .25rem; }
            .reports-scroll td:first-child > div > :first-child { padding: .25rem; }
            .reports-scroll td:first-child p:nth-child(2) { font-size: .875rem; line-height: 1.25rem; }
            .reports-scroll td:first-child p:nth-child(3) { font-size: .75rem; line-height: 1rem; }
            .reports-presence td:first-child { padding: .5rem; }
        }
        @media (prefers-color-scheme: dark) {
            .reports-scroll:focus-visible { outline-color: #86efac; }
            .reports-presence tbody td > div:is(.dark\:bg-pink-400\/60, .dark\:bg-green-500\/60) :is(.mt-2, p, .mt-2 *) { color: #fff; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto !important; }
            *, *::before, *::after { transition-duration: .01ms !important; }
        }
    </style>
</head>
<body class="bg-white text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
    <a href="#main-content" class="sr-only z-[100] rounded-lg bg-green-300 px-4 py-3 text-gray-950 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Przejdź do treści</a>

    <x-public-header />

    <main id="main-content" class="scroll-mt-24">
        <section id="ewidencja-czasu-pracy" class="scroll-mt-24 bg-[radial-gradient(ellipse_at_50%_43%,var(--tw-gradient-stops))] from-green-300/[0.14] to-transparent to-[62%] dark:from-green-300/[0.07]" aria-labelledby="record-title">
            <div class="mx-auto max-w-[85rem] px-4 py-14 sm:px-8 lg:pb-24 lg:pt-20">
                <div class="mx-auto max-w-4xl text-center">
                    <p class="mb-6 inline-flex items-center gap-2 rounded-full bg-green-100 px-4 py-2 text-sm font-bold text-green-900 dark:bg-green-300/15 dark:text-green-200">
                        <i class="fa-solid fa-chart-line fa-fw" aria-hidden="true"></i> Moduł Raporty WIBEST
                    </p>
                    <h1 id="record-title" class="text-4xl font-black leading-[1.05] tracking-tight text-gray-950 dark:text-white sm:text-6xl lg:text-7xl">Ewidencja <span class="text-green-300">czasu pracy</span></h1>
                    <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-gray-600 dark:text-gray-300 sm:text-xl">WIBEST zbiera godziny z RCP. W jednym miejscu sprawdzisz przepracowany czas, nadgodziny i nieobecności oraz porównasz je z grafikiem.</p>
                    <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        <x-button-link-green href="{{ route('register') }}" class="reports-button !min-h-11 justify-center">Wypróbuj WIBEST</x-button-link-green>
                        <x-button-link-neutral href="#jak-dziala" class="planning-system min-h-11 justify-center gap-2 !whitespace-normal text-center">
                            Zobacz, jak działa <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                        </x-button-link-neutral>
                    </div>
                </div>

                <div class="mx-auto mt-9 max-w-6xl rounded-[1.75rem] bg-green-50/70 p-[clamp(.375rem,1.2vw,1rem)] shadow-xl shadow-gray-900/10 ring-1 ring-inset ring-green-300/25 dark:bg-green-950/15 dark:shadow-black/25 dark:ring-green-300/15 sm:mt-12">
                    <div class="overflow-hidden rounded-[1.5rem] ring-1 ring-white/90 dark:ring-white/10">
                        @include('module-raporty-demo.record')
                    </div>
                </div>
                <p class="mx-auto mt-3 max-w-6xl text-sm text-gray-600 dark:text-gray-300">Dane przykładowe · {{ $rangeLabel }}<span class="xl:hidden"> · Przesuń tabelę, by zobaczyć wszystkie kolumny.</span></p>
            </div>
        </section>

        <div class="mx-auto max-w-[85rem] space-y-12 px-4 py-12 sm:px-8 sm:py-16 lg:space-y-16">
            <div id="jak-dziala" class="scroll-mt-24">
                @include('module-raporty-demo.document', [
                    'id' => 'przykladowy-pdf',
                    'heading' => 'Przykładowy raport ewidencji',
                    'description' => 'Sprawdź, jak w PDF wyglądają godziny pracy, nadgodziny i podsumowanie okresu dla jednej osoby.',
                    'file' => 'ewidencja',
                    'downloadName' => $recordDownloadName,
                    'widePreview' => true,
                    'width' => 1440,
                    'height' => 220,
                    'alt' => 'Ewidencja Anny Kowalskiej z godzinami pracy, urlopem i podsumowaniem okresu.',
                ])
            </div>

            <section id="lista-obecnosci" class="scroll-mt-24" aria-labelledby="presence-title">
                <div class="mb-5">
                    <h2 id="presence-title" class="text-3xl font-black tracking-tight sm:text-4xl">Lista obecności</h2>
                    <p class="mt-2 max-w-3xl text-lg leading-7 text-gray-600 dark:text-gray-300">Sprawdź, kto był w pracy i kto miał urlop. Lista pokazuje godziny rozpoczęcia i zakończenia pracy każdego dnia.</p>
                </div>
                <div class="overflow-hidden rounded-2xl shadow-sm ring-1 ring-gray-200 dark:ring-gray-700">
                    @include('module-raporty-demo.presence')
                </div>
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">Dane przykładowe · {{ $rangeLabel }}<span class="sm:hidden"> · Przesuń tabelę, by zobaczyć kolejne dni.</span></p>
            </section>

            @include('module-raporty-demo.document', [
                'id' => 'raport-listy-obecnosci',
                'heading' => 'Przykładowy raport listy obecności',
                'description' => 'W raporcie dla zespołu widać obecności i nieobecności dzień po dniu. Legenda wyjaśnia oznaczenia.',
                'file' => 'lista-obecnosci',
                'downloadName' => 'Lista obecności.pdf',
                'widePreview' => true,
                'width' => 1440,
                'height' => 235,
                'alt' => 'Raport obecności Anny Kowalskiej i Tomasza Nowaka z oznaczeniami RCP i urlopu.',
            ])

            <section id="wynagrodzenie" class="scroll-mt-24" aria-labelledby="payroll-title">
                <h2 id="payroll-title" class="flex flex-wrap items-center gap-x-3 gap-y-2 text-3xl font-black tracking-tight sm:text-4xl">
                    <span>Przykładowe wynagrodzenie</span>
                    <span class="whitespace-nowrap rounded-full bg-indigo-100 px-2.5 py-1 font-sans text-xs font-semibold uppercase tracking-wider text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-200">Beta</span>
                </h2>
                <p class="mt-2 max-w-3xl text-lg leading-7 text-gray-600 dark:text-gray-300">Zobacz wynagrodzenie brutto, kwotę do wypłaty i całkowity koszt zatrudnienia na przykładzie jednego rozliczenia.</p>
                <div class="reports-app mt-5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700 sm:p-6">
                    <h3 class="font-sans text-xl font-semibold">Podgląd wypłaty</h3>
                    <div class="mt-2 flex items-center gap-3">
                        <x-user-photo :user="$payrollEmployee" />
                        <p class="text-sm text-gray-600 dark:text-gray-300">{{ $payrollEmployee->name }} · październik 2026 · dane przykładowe</p>
                    </div>
                    <x-payroll.net-summary :calculation="$payrollExample" net-amount-class="text-green-300" class="!mb-0 !gap-3 min-[375px]:grid-cols-2 lg:!grid-cols-4 [&_dt]:text-gray-600 dark:[&_dt]:text-gray-300" />
                </div>
            </section>

            @include('module-raporty-demo.document', [
                'id' => 'pasek-wyplaty',
                'heading' => 'Przykładowy pasek wypłaty',
                'description' => 'Zobacz w PDF, jak WIBEST rozpisuje wynagrodzenie brutto, składki, zaliczkę PIT i kwotę netto.',
                'file' => 'pasek-wyplaty',
                'downloadName' => 'Pasek wypłaty.pdf',
                'width' => 1000,
                'height' => 450,
                'alt' => 'Fragment paska wypłaty Anny Kowalskiej z wynagrodzeniem brutto i pozycjami składek.',
            ])
        </div>

        <x-module-page-ending
            faq-title="Najczęstsze pytania o raporty"
            :questions="[
                ['Jakie dane pokazuje ewidencja czasu pracy?', 'W ewidencji sprawdzisz przepracowane godziny, nadgodziny i nieobecności oraz porównasz zarejestrowany czas z grafikiem.'],
                ['Czym różni się lista obecności od ewidencji czasu pracy?', 'Lista obecności pokazuje, kto danego dnia pracował lub był nieobecny oraz o której zaczął i skończył pracę. Ewidencja podsumowuje czas pracy wybranej osoby w danym okresie.'],
                ['Co zawiera pasek wypłaty?', 'Pasek rozpisuje wynagrodzenie brutto, składki, zaliczkę PIT i kwotę netto do wypłaty.'],
                ['Czy mogę zobaczyć przykładowe raporty przed rejestracją?', 'Tak. Na tej stronie pobierzesz przykładową ewidencję czasu pracy, listę obecności i pasek wypłaty w formacie PDF.'],
            ]"
            cta-heading-id="try-reports"
            cta-title="Sprawdź raporty na danych swojego zespołu"
            cta-description="Rejestruj czas pracy, sprawdzaj obecność i rozliczaj wynagrodzenia w WIBEST."
        />
    </main>

    <x-public-footer />
    @livewireScripts
</body>
</html>
