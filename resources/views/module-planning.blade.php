@php
    [$days, $users] = \App\View\PlanningDemo::week();
@endphp
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Zaplanuj godziny pracy całego zespołu w WIBEST. Zobacz stałe i zmienne grafiki, porównaj plan z czasem zarejestrowanym w RCP i wykorzystaj dane w raportach.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Moduł Planning – grafik pracy zespołu | WIBEST">
    <meta property="og:url" content="{{ route('module.planning') }}">
    <link rel="canonical" href="{{ route('module.planning') }}">
    <title>Moduł Planning – grafik pracy zespołu | WIBEST</title>
    <x-public-site-assets />
    <style>
        body { font-family: Lato, ui-sans-serif, system-ui, sans-serif; }
        h1, h2, h3 { font-family: Raleway, ui-sans-serif, system-ui, sans-serif; }
        .planning-app, .planning-app :is(h2, h3), .planning-system { font-family: Figtree, ui-sans-serif, system-ui, sans-serif; }
        .planning-balance { text-wrap: balance; }
        .planning-hero { background: radial-gradient(ellipse at 50% 43%, rgb(147 197 253 / .18), transparent 62%); }
        .planning-hero-preview {
            padding: clamp(.375rem, 1.2vw, 1rem);
            border-radius: 1.75rem;
            background: rgb(239 246 255 / .65);
            box-shadow: inset 0 0 0 1px rgb(147 197 253 / .25),
                0 28px 65px -40px rgb(30 64 175 / .28);
        }
        .planning-hero-preview > .planning-app {
            overflow: hidden;
            border-radius: 1.125rem;
            background: white;
            box-shadow: 0 0 0 1px rgb(148 163 184 / .16);
        }
        .planning-shadow { box-shadow: 0 24px 70px -32px rgb(17 24 39 / .30); }
        .planning-week-table { table-layout: fixed; }
        .planning-week-table thead, .planning-week-table tr > :first-child { position: static; }
        .planning-week-table thead th:first-child { width: 27%; padding-left: 1.25rem; }
        .planning-week-table tbody td { min-width: 0; padding: .375rem; }
        .planning-week-table tbody td:first-child { padding: .75rem; }
        .planning-week-table tbody tr:last-child { border-bottom: 0; }
        .planning-week-table tbody td > .rounded-2xl { height: auto; min-height: 8.25rem; }
        .planning-week-table tbody td > .rounded-2xl > :first-child { height: auto; }
        .planning-week-table tbody td > .rounded-2xl .leading-tight > :first-child { letter-spacing: 0; }
        .planning-type-tile .tracking-widest.uppercase.flex { flex-direction: row; gap: .15rem; }
        .planning-type-tile span[class~="sm:flex"] { display: inline; }
        .planning-type-tile span[class~="sm:hidden"] { display: none; }
        .planning-tablet .planning-calendar-grid .rounded-2xl { min-height: 8rem; border-radius: .75rem; }
        .planning-tablet .planning-calendar-grid .rounded-2xl > :first-child { height: auto; }
        .planning-tablet .planning-calendar-grid .leading-tight > :last-child { display: none; }
        .planning-tablet .planning-calendar-grid .tracking-widest { letter-spacing: 0; }
        .planning-tablet .planning-calendar-grid .leading-tight > :first-child { flex-direction: column; }
        .planning-tablet .planning-calendar-grid p { max-width: none; }
        .planning-compact-table { table-layout: fixed; }
        .planning-compact-table thead { position: static; }
        .planning-compact-table th:first-child {
            width: 30%;
            padding-left: clamp(.875rem, 2vw, 1.5rem);
        }
        .planning-compact-table tr > td:first-child {
            position: static;
            min-width: 0;
            padding: .75rem .5rem;
            padding-left: clamp(.875rem, 2vw, 1.5rem);
        }
        .planning-compact-table td:first-child > div { gap: .25rem; }
        .planning-compact-table td:first-child .rounded-2xl { padding: 0; }
        .planning-compact-table td:first-child .text-lg { font-size: .75rem; line-height: 1.2; }
        .planning-compact-table td:first-child img { width: 1.75rem; height: 1.75rem; }
        .planning-compact-table th { padding: .5rem .125rem; font-size: .6rem; }
        .planning-compact-table td:not(:first-child) { padding: .2rem; }
        @media (max-width: 639px) {
            .planning-compact-table td:first-child > div { flex-direction: column; }
            .planning-compact-table td:first-child .uppercase { font-size: .45rem; letter-spacing: 0; }
        }
        .planning-type-tile > div > .rounded-2xl, .planning-type-tile > .rounded-2xl { min-height: 8.5rem; }
        [data-planning-team] input:checked + label .planning-selected { display: inline-flex; }
        @media (prefers-color-scheme: dark) {
            .planning-hero-preview {
                background: rgb(30 58 138 / .12);
                box-shadow: inset 0 0 0 1px rgb(147 197 253 / .12),
                    0 28px 65px -40px rgb(0 0 0 / .65);
            }
            .planning-hero-preview > .planning-app {
                background: rgb(31 41 55);
                box-shadow: 0 0 0 1px rgb(148 163 184 / .14);
            }
            .planning-hero { background: radial-gradient(ellipse at 50% 43%, rgb(147 197 253 / .09), transparent 65%); }
            .planning-shadow { box-shadow: 0 24px 80px -36px rgb(0 0 0 / .8); }
            .planning-app :is(.bg-violet-300, .bg-violet-400) .leading-tight,
            .planning-app :is(.bg-violet-300, .bg-violet-400) .leading-tight > div {
                color: white;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .planning-site *, .planning-site *::before, .planning-site *::after { transition-duration: 0s !important; }
        }
    </style>
</head>
<body class="planning-site bg-white text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
    <a href="#main-content" class="sr-only z-[100] rounded-lg bg-green-300 px-4 py-3 text-gray-950 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Przejdź do treści</a>

    <x-public-header />

    <main id="main-content">
        <section class="planning-hero border-b border-gray-100 dark:border-gray-800">
            <div class="mx-auto max-w-[85rem] px-4 pb-14 pt-14 sm:px-8 lg:pb-24 lg:pt-20">
                <div class="mx-auto max-w-4xl text-center">
                    <p class="mb-6 inline-flex items-center gap-2 rounded-full bg-blue-100 px-4 py-2 text-sm font-bold text-blue-900 dark:bg-blue-300/15 dark:text-blue-200">
                        <i class="fa-solid fa-calendar-days fa-fw" aria-hidden="true"></i> Moduł Planning WIBEST
                    </p>
                    <h1 class="planning-balance text-4xl font-black leading-[1.05] tracking-tight text-gray-950 dark:text-white sm:text-6xl lg:text-7xl">
                        Grafik pracy zespołu <span class="text-blue-300">bez Excela.</span>
                    </h1>
                    <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-gray-600 dark:text-gray-300 sm:text-xl">
                        Zaplanuj pracę całego zespołu w kilka minut. Gdy pracownicy zarejestrują godziny w RCP, zobaczysz, jak plan został zrealizowany.
                    </p>
                    <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        <x-button-link-green href="{{ route('register') }}" class="planning-system min-h-11 justify-center !whitespace-normal text-center">Wypróbuj WIBEST</x-button-link-green>
                        <x-button-link-neutral href="#jak-dziala" class="planning-system min-h-11 justify-center gap-2 !whitespace-normal text-center">
                            Zobacz, jak działa <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                        </x-button-link-neutral>
                    </div>
                </div>
                <div id="jak-dziala" class="planning-hero-preview mx-auto mt-9 max-w-6xl scroll-mt-24 sm:mt-12">
                    @include('module-planning-demo.team-week')
                </div>
            </div>
        </section>

        <section aria-labelledby="plan-types" class="mx-auto max-w-[85rem] px-4 py-16 sm:px-8 sm:py-24 lg:py-28">
            <div class="max-w-3xl">
                <h2 id="plan-types" class="planning-balance text-3xl font-black tracking-tight sm:text-5xl">Grafik dopasowany do Twojego zespołu.</h2>
                <p class="mt-5 text-lg leading-8 text-gray-600 dark:text-gray-300">Jedni pracują o stałych porach, inni zmieniają godziny w ciągu tygodnia. Oba rodzaje grafiku zobaczysz obok siebie.</p>
            </div>
            @include('module-planning-demo.plan-types')
        </section>

        <section aria-labelledby="team-planning" class="bg-gray-50 py-16 dark:bg-gray-800/60 sm:py-24 lg:py-28">
            <div class="mx-auto grid max-w-[85rem] items-center gap-10 px-4 sm:px-8 lg:grid-cols-[.8fr_1.2fr] lg:gap-16">
                <div>
                    <h2 id="team-planning" class="planning-balance text-3xl font-black tracking-tight sm:text-5xl">Jeden widok. Cały zespół.</h2>
                    <p class="mt-5 text-lg leading-8 text-gray-600 dark:text-gray-300">Sprawdź, kto pracuje, o której zaczyna i kiedy ma wolne. Jeśli kilka osób ma pracować na tej samej zmianie, wybierz je i dodaj grafik za jednym razem.</p>
                </div>
                @include('module-planning-demo.team-overview')
            </div>
        </section>

        <section aria-labelledby="plan-rcp" class="mx-auto max-w-[85rem] px-4 py-16 sm:px-8 sm:py-24 lg:py-28">
            <div class="mx-auto max-w-3xl text-center">
                <p class="text-sm font-bold uppercase tracking-[.18em] text-green-700 dark:text-green-300">Planning i RCP</p>
                <h2 id="plan-rcp" class="planning-balance mt-4 text-3xl font-black tracking-tight sm:text-5xl">Sprawdź, jak plan został zrealizowany.</h2>
                <p class="mt-5 text-lg leading-8 text-gray-600 dark:text-gray-300">Widzisz, kiedy pracownik rozpoczął i zakończył pracę. Bilans dnia pokazuje, ile zarejestrowanego czasu brakuje do normy albo ile ją przekracza.</p>
            </div>
            <div class="mx-auto mt-9 max-w-4xl rounded-[1.5rem] bg-green-50 p-2 dark:bg-green-950/30 sm:rounded-[2rem] sm:p-4 lg:mt-12">
                @include('module-planning-demo.comparison')
            </div>
            <p class="mx-auto mt-5 max-w-2xl text-center text-sm leading-6 text-gray-600 dark:text-gray-400">Tomasz zaczął 4 minuty po planowanej godzinie i skończył 12 minut później. Łącznie przepracował 8 minut więcej, niż przewidywał grafik.</p>
        </section>

        <section aria-labelledby="mobile-planning" class="border-y border-gray-100 bg-gray-50 py-16 dark:border-gray-800 dark:bg-gray-800/60 sm:py-24">
            <div class="mx-auto grid max-w-[85rem] items-center gap-9 px-4 sm:px-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:gap-12">
                <div class="lg:order-2">
                    <h2 id="mobile-planning" class="planning-balance text-3xl font-black tracking-tight sm:text-5xl">Grafik pod ręką.</h2>
                    <p class="mt-5 max-w-xl text-lg leading-8 text-gray-600 dark:text-gray-300">Godziny zmian i dni wolne zawsze pod ręką.</p>
                </div>
                @include('module-planning-demo.mobile')
            </div>
        </section>

        <x-module-page-ending
            accent="blue"
            faq-title="Najczęstsze pytania o Planning"
            :questions="[
                ['Czym różni się plan stały od zmiennego?', 'Plan stały sprawdza się przy powtarzalnych godzinach pracy. Plan zmienny pozwala ustalić inne godziny na poszczególne dni. Oba rodzaje planu są widoczne w jednym grafiku.'],
                ['Czy można dodać tę samą zmianę kilku osobom?', 'Tak. Wybierz osoby, które mają pracować o tych samych godzinach, i dodaj im grafik za jednym razem.'],
                ['Jak porównać grafik z przepracowanym czasem?', 'WIBEST zestawia plan z godzinami zarejestrowanymi w RCP. Bilans dnia pokazuje, o ile zarejestrowany czas różni się od zaplanowanego.'],
                ['Czy grafik można sprawdzić na telefonie?', 'Tak. W przeglądarce telefonu można sprawdzić godziny zmian i dni wolne.'],
            ]"
            cta-heading-id="try-planning"
            cta-title="Zaplanuj pracę. WIBEST zajmie się resztą."
            cta-description="Planning, rejestracja czasu pracy i raporty w jednym systemie."
        />
    </main>

    <x-public-footer />

    <script>
        document.querySelectorAll('[data-planning-month]').forEach(button => {
            button.addEventListener('click', () => {
                const month = new Date(@js($days->first()->format('Y-m').'-15T12:00:00'));
                month.setMonth(month.getMonth() + Number(button.dataset.planningMonth));
                const url = new URL(window.location.href);
                url.searchParams.set('month', month.getFullYear() + '-' + String(month.getMonth() + 1).padStart(2, '0'));
                url.hash = 'jak-dziala';
                window.location.assign(url);
            });
        });
    </script>
    @livewireScripts
</body>
</html>
