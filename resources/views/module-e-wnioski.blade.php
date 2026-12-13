@php
    $employee = (new \App\Models\User())->forceFill([
        'name' => 'Anna Nowak',
        'position' => 'Specjalistka ds. obsługi klienta',
        'role' => 'użytkownik',
        'working_hours_start_day' => 'poniedziałek',
        'working_hours_stop_day' => 'piątek',
        'working_hours_regular' => 'stały',
    ]);
    $employee->exists = false;

    $manager = (new \App\Models\User())->forceFill([
        'name' => 'Piotr Zieliński',
        'position' => 'Kierownik zespołu',
        'role' => 'kierownik',
    ]);
    $manager->exists = false;

    $makeRequest = function (array $attributes, \App\Models\User $person) use ($manager) {
        $request = (new \App\Models\Leave())->forceFill(array_merge([
            'id' => 1048,
            'company_id' => 1,
            'user_id' => 1,
            'manager_id' => 2,
            'type' => 'urlop wypoczynkowy',
            'status' => 'oczekujące',
            'start_date' => '2026-12-14',
            'end_date' => '2026-12-18',
            'days' => 5,
            'working_days' => 5,
            'non_working_days' => 0,
            'is_used' => false,
            'created_at' => \Carbon\Carbon::parse('2026-12-03 09:24'),
        ], $attributes));
        $request->exists = false;
        $request->setRelation('user', $person);
        $request->setRelation('manager', $manager);
        return $request;
    };

    $demoLeave = $makeRequest([], $employee);
    $mobileLeave = clone $demoLeave;
    $mobileLeave->status = 'oczekujące';
    $secondEmployee = (new \App\Models\User())->forceFill(['name' => 'Michał Kowalski', 'position' => 'Pracownik terenowy', 'role' => 'użytkownik']);
    $secondEmployee->exists = false;
    $thirdEmployee = (new \App\Models\User())->forceFill(['name' => 'Oliwia Wiśniewska', 'position' => 'Koordynatorka', 'role' => 'użytkownik']);
    $thirdEmployee->exists = false;
    $demoRequests = collect([
        $demoLeave,
        $makeRequest(['id' => 1047, 'type' => 'praca zdalna', 'start_date' => '2026-12-08', 'end_date' => '2026-12-08', 'days' => 1, 'working_days' => 1], $secondEmployee),
        $makeRequest(['id' => 1046, 'type' => 'wolne za nadgodziny', 'start_date' => '2026-12-11', 'end_date' => '2026-12-11', 'days' => 1, 'working_days' => 1], $thirdEmployee),
    ]);

    $requestTypes = [
        'urlop wypoczynkowy',
        'zwolnienie lekarskie',
        'praca zdalna',
        'wolne za nadgodziny',
        'opieka nad dzieckiem do 14 lat',
        'delegacja',
        'urlop bezpłatny',
        'urlop okolicznościowy',
    ];
@endphp
<!doctype html>
<html lang="pl" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moduł e-Wnioski – wnioski pracownicze online | WIBEST</title>
    <meta name="description" content="Zobacz, jak naprawdę wygląda obsługa wniosków pracowniczych w WIBEST. Składanie, akceptacja, statusy i historia w jednym miejscu.">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:locale" content="pl_PL">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="WIBEST">
    <meta property="og:title" content="Moduł e-Wnioski | WIBEST">
    <meta property="og:description" content="Pracownik składa wniosek online. Ty rozpatrujesz go w kilka chwil, a WIBEST porządkuje cały proces.">
    <meta property="og:image" content="{{ asset('wibest-og.jpg') }}">
    <link rel="icon" href="{{ asset('wibest_icon_transparent_bg.png') }}" type="image/png">
    <x-public-site-assets />
    <style>
        body { font-family: "Lato", sans-serif; }
        h1, h2, h3 { font-family: "Raleway", sans-serif; }
        .system-font, .system-font :is(h2, h3) { font-family: Figtree, ui-sans-serif, system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
        .text-balance { text-wrap: balance; }
        .requests-hero {
            background: radial-gradient(ellipse at 50% 45%, rgb(249 168 212 / .10), transparent 52%),
                        linear-gradient(180deg, #fff 20%, #f8fafc 100%);
        }
        .requests-hero-preview {
            position: relative;
            isolation: isolate;
            background: linear-gradient(155deg, rgb(255 255 255 / .96), rgb(241 245 249 / .86));
            border: 1px solid rgb(203 213 225 / .65);
            box-shadow: inset 0 1px 0 white, 0 24px 64px -40px rgb(15 23 42 / .22);
        }
        .requests-hero-preview::before {
            content: "";
            position: absolute;
            inset: 8px;
            z-index: -1;
            border-radius: calc(2rem - 8px);
            border: 1px solid rgb(255 255 255 / .9);
            pointer-events: none;
        }
        .product-stage { background-image: radial-gradient(circle, rgb(190 24 93 / .14) 1px, transparent 1px); background-size: 18px 18px; }
        .requests-process {
            background: radial-gradient(ellipse at 92% 38%, rgb(249 168 212 / .07), transparent 52%),
                        linear-gradient(180deg, #f8fafc, #fff 32%, #f8fafc);
        }
        @media (prefers-color-scheme: dark) {
            .requests-hero {
                background: radial-gradient(ellipse at 50% 45%, rgb(190 24 93 / .08), transparent 52%),
                            linear-gradient(180deg, #111827 20%, #101722 100%);
            }
            .requests-hero-preview {
                background: linear-gradient(155deg, rgb(31 41 55 / .82), rgb(17 24 39 / .95));
                border-color: rgb(100 116 139 / .3);
                box-shadow: inset 0 1px 0 rgb(255 255 255 / .05), 0 24px 64px -40px rgb(0 0 0 / .6);
            }
            .requests-hero-preview::before { border-color: rgb(148 163 184 / .08); }
            .product-stage { background-image: radial-gradient(circle, rgb(249 168 212 / .14) 1px, transparent 1px); }
            .requests-process {
                background: radial-gradient(ellipse at 92% 38%, rgb(190 24 93 / .05), transparent 52%),
                            linear-gradient(180deg, #101722, #111827 32%, #101722);
            }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto !important; }
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body class="overflow-x-clip bg-white pt-20 text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100 md:pt-0">
    <a href="#main-content" class="sr-only z-[100] rounded-lg bg-green-300 px-4 py-3 text-gray-950 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Przejdź do treści</a>

    <x-public-header :fixed-on-mobile="true" />

    <main id="main-content" class="scroll-mt-24">
        <section class="requests-hero border-b border-gray-100 dark:border-gray-800">
            <div class="mx-auto max-w-[85rem] px-4 pb-16 pt-14 sm:px-8 lg:pb-24 lg:pt-20">
                <div class="mx-auto max-w-4xl text-center">
                    <p class="mb-6 inline-flex items-center gap-2 rounded-full bg-pink-100 px-4 py-2 text-sm font-bold text-pink-900 dark:bg-pink-300/15 dark:text-pink-200"><i class="fa-solid fa-inbox fa-fw" aria-hidden="true"></i> Moduł e-Wnioski WIBEST</p>
                    <h1 class="text-balance text-4xl font-black leading-[1.05] tracking-tight text-gray-950 dark:text-white sm:text-6xl sm:leading-[1.03] lg:text-7xl">e-Wnioski <span class="text-pink-300">bez papierologii.</span></h1>
                    <p class="mx-auto mt-7 max-w-3xl text-lg leading-8 text-gray-600 dark:text-gray-300 sm:text-xl">Pracownik składa wniosek online. Ty rozpatrujesz go w kilka chwil, a WIBEST pilnuje statusu, terminów i historii — bez kartek, maili i dopytywania.</p>
                    <div class="mt-9 flex flex-col justify-center gap-3 sm:flex-row">
                        <x-button-link-pink :href="route('register')" class="system-font min-h-11 justify-center text-center">Wypróbuj WIBEST za darmo</x-button-link-pink>
                        <x-button-link-neutral href="#jak-dziala" class="system-font min-h-11 justify-center gap-2 !whitespace-normal text-center">Zobacz, jak to działa <i class="fa-solid fa-arrow-down" aria-hidden="true"></i></x-button-link-neutral>
                    </div>
                    <p class="mt-5 text-sm text-gray-500 dark:text-gray-400">Rzeczywisty interfejs WIBEST · bez danych klientów · komputer i telefon</p>
                </div>
                <div class="requests-hero-preview mx-auto mt-10 max-w-6xl rounded-[2rem] p-3 sm:mt-12 sm:p-4 lg:p-10">
                    @include('module-e-wnioski-demo.dashboard-preview')
                </div>
            </div>
        </section>

        <section id="jak-dziala" class="requests-process scroll-mt-24 py-20 lg:py-28">
            <div class="mx-auto max-w-[85rem] px-4 sm:px-8">
                <div class="max-w-3xl">
                    <p class="text-sm font-bold uppercase tracking-[.2em] text-pink-600 dark:text-pink-300">Tak to działa</p>
                    <h2 class="text-balance mt-4 text-4xl font-black tracking-tight sm:text-5xl">Złożenie wniosku w trzech krokach.</h2>
                    <p class="mt-5 max-w-2xl text-lg leading-8 text-gray-600 dark:text-gray-300">Wybierz użytkownika, rodzaj wniosku i termin. Sprawdź formularz z panelu WIBEST na przykładowych danych.</p>
                </div>
                <div class="requests-hero-preview mt-10 rounded-[2rem] p-3 sm:mt-12 sm:p-4 lg:p-10">
                    @include('module-e-wnioski-demo.request-form')
                </div>
            </div>
        </section>

        <section class="border-y border-gray-200/60 bg-gray-50 py-20 dark:border-gray-700/50 dark:bg-gray-800/60 lg:py-28">
            <div class="mx-auto grid max-w-[85rem] gap-10 px-4 sm:px-8 lg:grid-cols-[minmax(0,.8fr)_minmax(0,1.2fr)] lg:items-center lg:gap-16">
                <div class="max-w-xl">
                    <p class="text-sm font-bold uppercase tracking-[.2em] text-pink-600 dark:text-pink-300">Widok przełożonego</p>
                    <h2 class="text-balance mt-4 text-4xl font-black tracking-tight sm:text-5xl">Termin i decyzja w jednym miejscu.</h2>
                    <p class="mt-5 text-lg leading-8 text-gray-600 dark:text-gray-300">Sprawdź, jak akceptacja lub odrzucenie zmienia status przykładowego wniosku.</p>
                </div>
                <div class="min-w-0 rounded-[2rem] border border-gray-200 bg-white/60 p-3 shadow-sm sm:p-4 lg:col-start-2 lg:row-start-1 lg:p-6 dark:border-gray-600/50 dark:bg-gray-700/30">
                    @include('module-e-wnioski-demo.app-window')
                </div>
            </div>
        </section>

        <section id="rodzaje-wnioskow" class="scroll-mt-24 py-24 lg:py-32">
            <div class="mx-auto max-w-[85rem] px-4 sm:px-8">
                <div class="grid gap-12 lg:grid-cols-[.75fr_1.25fr] lg:items-start">
                    <div class="max-w-xl lg:self-center"><p class="text-sm font-bold uppercase tracking-[.2em] text-pink-600 dark:text-pink-300">Różne potrzeby, jeden proces</p><h2 class="text-balance mt-4 text-4xl font-black tracking-tight sm:text-5xl">Wnioski, które naprawdę obsługuje WIBEST.</h2><p class="mt-6 text-lg leading-8 text-gray-600 dark:text-gray-300">Nie musisz tworzyć osobnego obiegu dla każdej nieobecności. Pracownik wybiera właściwy rodzaj, a wniosek zachowuje ten sam czytelny status i historię.</p></div>
                    @include('module-e-wnioski-demo.leave-balance')

                    <div x-data="{
                        expanded: false,
                        busy: false,
                        toggle() {
                            if (this.busy) return;
                            const list = this.$refs.list;
                            const before = list.getBoundingClientRect().height;
                            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                            if (reduced) { this.expanded = !this.expanded; return; }
                            this.busy = true;
                            if (this.expanded) {
                                const extra = this.$refs.extra;
                                extra.style.display = 'none';
                                const after = list.getBoundingClientRect().height;
                                extra.style.display = '';
                                this.animate(before, after, false);
                            } else {
                                list.style.height = before + 'px';
                                list.style.overflow = 'hidden';
                                this.expanded = true;
                                this.$nextTick(() => this.animate(before, list.scrollHeight, true));
                            }
                        },
                        animate(before, after, expanding) {
                            const list = this.$refs.list;
                            list.style.height = before + 'px';
                            list.style.overflow = 'hidden';
                            const animation = list.animate(
                                [{ height: before + 'px' }, { height: after + 'px' }],
                                { duration: 460, easing: 'cubic-bezier(.22,1,.36,1)', fill: 'forwards' }
                            );
                            animation.onfinish = () => {
                                this.expanded = expanding;
                                this.$nextTick(() => {
                                    list.style.height = '';
                                    list.style.overflow = '';
                                    animation.cancel();
                                    this.busy = false;
                                });
                            };
                        }
                    }" class="lg:col-span-2">
                    <div class="relative">
                    <div x-ref="list">
                    <ul id="all-request-types" class="grid content-start gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach($requestTypes as $type)
                            <li class="system-font flex min-h-24 flex-wrap items-center gap-3 rounded-lg border-2 border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                                <x-leave-name :icon="config('leavetypes.icons.'.$type)" :type="$type" :shortcut="config('leavetypes.shortType.'.$type)" />
                                @if($type === 'urlop wypoczynkowy')
                                    <span class="text-xs font-semibold uppercase tracking-wide text-green-300">Pozostało 20 dni</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <ul x-ref="extra" x-cloak x-show="expanded" id="extra-request-types" class="mt-3 grid content-start gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach(array_diff(array_keys(config('leavetypes.icons')), $requestTypes) as $type)
                            <li class="system-font flex min-h-24 items-center rounded-lg border-2 border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800"><x-leave-name :icon="config('leavetypes.icons.'.$type)" :type="$type" :shortcut="config('leavetypes.shortType.'.$type)" /></li>
                        @endforeach
                    </ul>
                    </div>
                    <div x-show="!expanded" x-transition.opacity.duration.200ms class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-white/90 to-transparent dark:from-gray-900/90" aria-hidden="true"></div>
                    </div>
                    <div class="mt-6 text-center">
                        <x-button-back type="button" class="min-h-11" x-on:click="toggle()" x-bind:disabled="busy" x-bind:aria-expanded="expanded" aria-controls="extra-request-types"><span x-text="expanded ? 'Pokaż mniej' : 'Pokaż wszystkie wnioski'">Pokaż wszystkie wnioski</span></x-button-back>
                    </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="mobile" class="scroll-mt-24 border-y border-gray-100 bg-gray-50 py-24 dark:border-gray-800 dark:bg-gray-800/60 lg:py-32">
            <div class="mx-auto grid max-w-[85rem] grid-cols-1 gap-14 px-4 sm:px-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,.8fr)] lg:items-center">
                <div>
                    <p class="text-sm font-bold uppercase tracking-[.2em] text-pink-600 dark:text-pink-300">W biurze i poza nim</p>
                    <h2 class="text-balance mt-4 text-4xl font-black tracking-tight sm:text-5xl">Wniosek można złożyć także z telefonu.</h2>
                    <p class="mt-6 max-w-2xl text-lg leading-8 text-gray-600 dark:text-gray-300">Responsywny widok WIBEST porządkuje te same dane w wygodnej karcie. Pracownik sprawdza status bez telefonu do kadr, a przełożony może szybko zareagować poza biurem.</p>
                    <ul class="mt-8 grid gap-4 sm:grid-cols-2">
                        @foreach(['Ten sam status na każdym urządzeniu','Czytelny termin i wymiar wniosku','Duże, wygodne przyciski','Bez instalowania osobnej aplikacji'] as $benefit)
                            <li class="flex items-start gap-3"><span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-pink-100 text-xs text-pink-800 dark:bg-pink-300/15 dark:text-pink-200"><i class="fa-solid fa-check" aria-hidden="true"></i></span><span class="font-semibold">{{ $benefit }}</span></li>
                        @endforeach
                    </ul>
                </div>
                <div class="product-stage min-w-0 rounded-[2rem] p-3 sm:p-8 max-sm:[&_.whitespace-nowrap]:whitespace-normal max-sm:[&_.whitespace-nowrap.flex]:flex-wrap">
                    @include('module-e-wnioski-demo.mobile-card')
                </div>
            </div>
        </section>

        <section class="py-24 lg:py-32">
            <div class="mx-auto max-w-[85rem] px-4 sm:px-8">
                <div class="mx-auto max-w-3xl text-center"><p class="text-sm font-bold uppercase tracking-[.2em] text-pink-600 dark:text-pink-300">Mniej papierów. Mniej pytań. Więcej porządku.</p><h2 class="text-balance mt-4 text-4xl font-black tracking-tight sm:text-5xl">Jeden prosty proces dla całej firmy.</h2></div>
                <div class="mt-14 grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach([
                        ['fa-file-circle-plus','Szybkie składanie','Pracownik uzupełnia wniosek online, kiedy mu wygodnie.'],
                        ['fa-check-double','Decyzja bez zwłoki','Przełożony ma najważniejsze informacje i akcje w jednym miejscu.'],
                        ['fa-signal','Jasny status','Każdy od razu wie, czy wniosek czeka, został zaakceptowany czy odrzucony.'],
                        ['fa-clock-rotate-left','Pełna historia','Zmiany i decyzje zostają przy wniosku, a nie w rozproszonych wiadomościach.'],
                        ['fa-calendar-check','Powiązanie z czasem pracy','Dni robocze, wolne i kalendarz pomagają ocenić realny wymiar wniosku.'],
                        ['fa-mobile-screen-button','Dostęp z każdego miejsca','Ten sam uporządkowany proces działa na komputerze i telefonie.'],
                    ] as [$icon, $title, $copy])
                        <article><span class="flex h-12 w-12 items-center justify-center rounded-xl bg-pink-100 text-pink-800 dark:bg-pink-300/15 dark:text-pink-200"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span><h3 class="mt-6 text-xl font-bold">{{ $title }}</h3><p class="mt-3 leading-7 text-gray-600 dark:text-gray-300">{{ $copy }}</p></article>
                    @endforeach
                </div>
            </div>
        </section>

        <x-module-page-ending
            accent="pink"
            faq-title="Najczęstsze pytania o e-Wnioski"
            :questions="[
                ['Jak pracownik składa wniosek?', 'Pracownik loguje się do WIBEST, wybiera rodzaj wniosku i podaje termin. Po wysłaniu może sprawdzić status wniosku w panelu.'],
                ['Kto rozpatruje wnioski?', 'Przełożony widzi wnioski do rozpatrzenia i może je zaakceptować albo odrzucić. Decyzja zostaje w historii wniosku.'],
                ['Gdzie można sprawdzić pozostałe dni urlopu?', 'Saldo urlopu pokazuje, ile dni przysługuje pracownikowi, ile już wykorzystał i ile mu pozostało.'],
                ['Czy można złożyć wniosek z telefonu?', 'Tak. Pracownik może otworzyć WIBEST w przeglądarce telefonu, złożyć wniosek i sprawdzić jego status.'],
            ]"
            cta-title="Zamień papierowe wnioski na kilka kliknięć."
            cta-description="Daj pracownikom prosty formularz, przełożonym szybką decyzję, a firmie porządek, który nie znika w segregatorze."
        />
    </main>

    <x-public-footer />
    @livewireScripts
</body>
</html>

