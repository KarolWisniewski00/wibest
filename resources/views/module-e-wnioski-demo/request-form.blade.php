@php
    $people = $demoRequests->pluck('user')->push($manager);
    foreach (['Julia Wójcik', 'Adam Mazur', 'Zofia Kaczmarek', 'Tomasz Lewandowski', 'Marta Dąbrowska', 'Paweł Kamiński', 'Ewa Szymańska', 'Kamil Woźniak'] as $name) {
        $person = (new \App\Models\User())->forceFill(['name' => $name, 'role' => 'użytkownik']);
        $person->exists = false;
        $people->push($person);
    }
    $calendarEntries = [];
    foreach ($people as $index => $person) {
        $base = now()->startOfMonth()->addDays(6 + $index);
        $calendarEntries[$person->name] = [
            $base->toDateString() => ['label' => 'RCP · 8 h', 'detail' => 'Czas pracy 08:00–16:00', 'type' => 'rcp'],
            $base->copy()->addDay()->toDateString() => ['label' => 'RCP · 9 h', 'detail' => 'Czas pracy 07:00–16:00', 'type' => 'rcp'],
            $base->copy()->addDays(4)->toDateString() => ['label' => 'UW', 'detail' => 'Urlop wypoczynkowy · zaakceptowane', 'type' => 'leave'],
            $base->copy()->addDays(5)->toDateString() => ['label' => 'UW', 'detail' => 'Urlop wypoczynkowy · zaakceptowane', 'type' => 'leave'],
        ];
    }
    $types = config('leavetypes.icons');
    $holidays = [];
    for ($date = now()->startOfYear()->subYear(); $date->year <= now()->year + 2; $date->addDay()) {
        if ($holiday = \App\Services\PolishHoliday::name($date)) {
            $holidays[$date->toDateString()] = $holiday;
        }
    }
@endphp
<div x-data="{
    step: 1, person: '', kind: '', searchUser: '', searchType: '', showUsers: false, showTypes: false,
    toast: false, toastTimer: null, toastType: 'success', toastMessage: '', errors: {},
    notify(type, message) {
        this.toast = false;
        clearTimeout(this.toastTimer);
        this.toastType = type;
        this.toastMessage = message;
        this.$nextTick(() => {
            this.toast = true;
            this.toastTimer = setTimeout(() => this.toast = false, 5000);
        });
    },
    validDate(value) {
        return typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value) && !Number.isNaN(Date.parse(value)) && new Date(value).toISOString().slice(0, 10) === value;
    },
    validate(until) {
        this.errors = {};
        if (!Object.hasOwn(this.entries, this.person)) this.errors.person = 'Wybierz użytkownika z listy.';
        if (until >= 2 && !{{ Js::from(array_keys($types)) }}.includes(this.kind)) this.errors.kind = 'Wybierz rodzaj wniosku.';
        if (until >= 3) {
            if (!this.validDate(this.start)) this.errors.dates = 'Wybierz datę rozpoczęcia w kalendarzu.';
            else if (!this.validDate(this.end)) this.errors.dates = 'Wybierz datę zakończenia w kalendarzu.';
            else if (this.end < this.start) this.errors.dates = 'Data zakończenia musi przypadać w dniu rozpoczęcia lub później.';
            else {
                const conflicts = Object.entries(this.entries[this.person] || {}).filter(([date]) => date >= this.start && date <= this.end);
                for (const [date, entry] of conflicts) {
                    this.errors['conflict-' + date] = this.format(date) + ' · ' + entry.detail + '. Wybierz zakres bez kolizji.';
                }
            }
        }
        if (!Object.keys(this.errors).length) return true;
        this.step = this.errors.person ? 1 : (this.errors.kind ? 2 : 3);
        this.notify('error', 'Formularz zawiera błędy. Sprawdź wymagane pola i zakres dat.');
        this.$nextTick(() => this.$refs.validation.focus());
        return false;
    },
    expand(list) {
        const element = this.$refs[list];
        const height = element.getBoundingClientRect().height;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!reduced) {
            element.style.height = height + 'px';
            element.style.overflow = 'hidden';
        }
        if (list === 'users') this.showUsers = true;
        else this.showTypes = true;
        this.$nextTick(() => {
            if (reduced) return;
            const animation = element.animate(
                [{ height: height + 'px' }, { height: element.scrollHeight + 'px' }],
                { duration: 420, easing: 'cubic-bezier(.22,1,.36,1)', fill: 'forwards' }
            );
            animation.onfinish = () => {
                element.style.height = '';
                element.style.overflow = '';
                animation.cancel();
            };
        });
    },
    save() {
        if (!this.validate(3)) return;
        this.person = ''; this.kind = ''; this.start = null; this.end = null;
        this.searchUser = ''; this.searchType = ''; this.showUsers = false; this.showTypes = false;
        this.month = new Date().getMonth(); this.year = new Date().getFullYear();
        this.move(1);
        this.notify('success', 'Przykładowy wniosek zapisany.');
    },
    destroy() { clearTimeout(this.toastTimer); },
    start: null, end: null, entries: {{ Js::from($calendarEntries) }}, holidays: {{ Js::from($holidays) }}, month: new Date().getMonth(), year: new Date().getFullYear(),
    entry(date) { return this.entries[this.person]?.[date]; },
    dayClass(date) {
        const taken = !!this.entry(date);
        if (date === this.start || date === this.end) return taken ? 'leave-pick-rose-edge' : 'leave-pick-green-edge';
        if (this.start && this.end && date > this.start && date < this.end) return taken ? 'leave-pick-rose-range' : 'leave-pick-green-range';
        return taken ? 'leave-pick-taken !cursor-pointer' : 'leave-pick-available';
    },
    available(step) { return step === 1 || (step === 2 && !!this.person) || (step === 3 && !!this.person && !!this.kind); },
    matches(value, query) { return value.toLocaleLowerCase('pl').includes(query.trim().toLocaleLowerCase('pl')); },
    move(step) {
        if (step > this.step && !this.validate(step - 1)) return;
        this.errors = {};
        this.step = step;
        this.$nextTick(() => this.$refs.heading.focus({ preventScroll: true }));
    },
    pick(date) {
        if (!this.start || this.end) { this.start = date; this.end = null; }
        else {
            const from = date < this.start ? date : this.start;
            const to = date > this.start ? date : this.start;
            this.end = to;
            this.start = from;
        }
    },
    format(date) { return date ? date.split('-').reverse().join('.') : 'Wybierz datę'; },
    shift(amount) { const date = new Date(this.year, this.month + amount, 1); this.year = date.getFullYear(); this.month = date.getMonth(); },
    title(offset) { return new Date(this.year, this.month + offset, 1).toLocaleDateString('pl', {month:'long',year:'numeric'}); },
    days(offset) {
        const first = new Date(this.year, this.month + offset, 1);
        const count = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
        const leading = (first.getDay() + 6) % 7;
        return Array.from({length: Math.ceil((leading + count) / 7) * 7}, (_, index) => {
            const date = new Date(first.getFullYear(), first.getMonth(), index - leading + 1);
            const iso = date.getFullYear() + '-' + String(date.getMonth()+1).padStart(2,'0') + '-' + String(date.getDate()).padStart(2,'0');
            return {iso, number:date.getDate(), outside:date.getMonth() !== first.getMonth()};
        });
    }
}" class="system-font rounded-lg bg-white p-4 text-gray-900 shadow dark:bg-gray-800 dark:text-gray-100 sm:p-6">
    <h3 x-ref="heading" tabindex="-1" class="scroll-mt-24 text-center text-xl font-semibold focus:outline-none">Złóż nowy wniosek w imieniu użytkownika</h3>
    <div x-cloak x-show="Object.keys(errors).length" x-ref="validation" tabindex="-1" role="alert" class="mb-4 mt-4 scroll-mt-24 rounded-xl border border-red-300/60 bg-white p-4 text-red-700 shadow-sm backdrop-blur-sm focus:outline-none focus:ring-2 focus:ring-red-400 dark:border-red-300/50 dark:bg-gray-800 dark:text-red-300">
        <div class="flex items-center border-b border-red-300/50 pb-3 dark:border-red-300/40">
            <i class="fa-solid fa-circle-exclamation fa-fw mr-3 shrink-0 text-xl" aria-hidden="true"></i>
            <span class="text-sm font-semibold tracking-wide">Sprawdź poprawność formularza</span>
        </div>
        <div class="ml-7 mt-3"><ul class="list-disc space-y-1 text-sm leading-relaxed"><template x-for="(message, field) in errors" :key="field"><li x-text="message"></li></template></ul></div>
    </div>
    <ol class="my-7 flex" aria-label="Kroki formularza">
        @foreach([['Wybierz użytkownika', '👤'], ['Wybierz rodzaj wniosku', '📋'], ['Wybierz zakres dat', '📅']] as [$label, $icon])
            <li class="relative w-1/3 text-center" :aria-current="step === {{ $loop->iteration }} ? 'step' : null">
                @unless($loop->first)<span class="absolute top-5 h-1 rounded bg-gray-200 dark:bg-gray-100" style="left:calc(-50% + 30px);width:calc(100% - 60px)" :class="step >= {{ $loop->iteration }} ? '!bg-green-300' : ''" aria-hidden="true"></span>@endunless
                <button type="button" class="relative mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-gray-100 text-gray-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-500 disabled:cursor-not-allowed" :class="step >= {{ $loop->iteration }} ? '!bg-green-300' : ''" :disabled="!available({{ $loop->iteration }})" x-on:click="move({{ $loop->iteration }})" aria-label="{{ $label }}">
                    <span class="text-lg" aria-hidden="true">{{ $icon }}</span>
                </button>
                <span class="relative mt-3 block px-1 text-xs font-semibold sm:text-base">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
    <div x-show="step === 1">
        <label for="demo-user-search" class="mb-4 block text-sm"><span class="mr-1" aria-hidden="true">👤</span>Wybierz użytkownika</label>
        <input id="demo-user-search" type="search" x-model="searchUser" placeholder="Szukaj użytkownika..." class="mb-4 min-h-11 w-full rounded-xl border-gray-200 bg-white p-3 text-sm focus:border-green-400 focus:ring-green-400 dark:border-gray-700 dark:bg-gray-800">
        <fieldset class="relative"><legend class="sr-only">Użytkownicy</legend><ul x-ref="users" class="grid content-start gap-4 md:grid-cols-3">
            @foreach($people as $person)
                <li x-show="matches(@js($person->name), searchUser) && (searchUser || showUsers || {{ $loop->index }} < 9)"
                    :class="{ 'max-md:hidden': !searchUser && !showUsers && {{ $loop->index }} >= 3 }">
                    <input id="demo-person-{{ $loop->index }}" type="radio" name="demo-person" value="{{ $person->name }}" x-model="person" x-on:change="start = null; end = null" class="peer sr-only">
                    <label for="demo-person-{{ $loop->index }}" class="inline-flex h-full min-h-20 w-full cursor-pointer items-center gap-2 rounded-lg border-2 border-gray-200 bg-white p-4 hover:bg-gray-50 peer-checked:border-green-300 peer-focus-visible:ring-2 peer-focus-visible:ring-green-400 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700">
                        <x-user-photo :user="$person" /><div class="flex flex-wrap items-center gap-2 text-xs"><x-status-gray>{{ $person->name }}</x-status-gray><x-user-role :user="$person" /></div>
                    </label>
                </li>
            @endforeach
        </ul><p x-show="errors.person" x-text="errors.person" class="mt-2 text-sm text-red-700 dark:text-red-300"></p><div x-show="!showUsers && !searchUser" class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-white/80 to-transparent dark:from-gray-800/80" aria-hidden="true"></div></fieldset>
        <div class="mt-4 min-h-11 text-center"><x-button-back type="button" x-show="!showUsers && !searchUser" x-on:click="expand('users')" class="min-h-11">Pokaż więcej</x-button-back></div>
    </div>
    <div x-cloak x-show="step === 2">
        <label for="demo-type-search" class="mb-4 block text-sm"><span class="mr-1" aria-hidden="true">📋</span>Rodzaje wniosków</label>
        <input id="demo-type-search" type="search" x-model="searchType" placeholder="Szukaj rodzaju wniosku..." class="mb-4 min-h-11 w-full rounded-xl border-gray-200 bg-white p-3 text-sm focus:border-green-400 focus:ring-green-400 dark:border-gray-700 dark:bg-gray-800">
        <fieldset class="relative"><legend class="sr-only">Rodzaje wniosków</legend><ul x-ref="types" class="grid content-start gap-4 lg:grid-cols-2 xl:grid-cols-3">
            @foreach($types as $type => $icon)
                <li x-show="matches(@js($type.' '.config('leavetypes.shortType.'.$type)), searchType) && (searchType || showTypes || {{ $loop->index }} < 9)"
                    :class="{ 'max-md:hidden': !searchType && !showTypes && {{ $loop->index }} >= 3 }">
                    <input id="demo-kind-{{ $loop->index }}" type="radio" name="demo-kind" value="{{ $type }}" x-model="kind" class="peer sr-only">
                    <label for="demo-kind-{{ $loop->index }}" class="inline-flex h-full min-h-24 w-full cursor-pointer items-center justify-between gap-2 rounded-lg border-2 border-gray-200 bg-white p-4 hover:bg-gray-50 peer-checked:border-green-300 peer-focus-visible:ring-2 peer-focus-visible:ring-green-400 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700">
                        <x-leave-name :icon="$icon" :type="$type" :shortcut="config('leavetypes.shortType.'.$type)" />
                        @if($type === 'urlop wypoczynkowy')<span class="text-xs font-semibold uppercase text-green-300">Pozostało 20 dni</span>@endif
                    </label>
                </li>
            @endforeach
        </ul><p x-show="errors.kind" x-text="errors.kind" class="mt-2 text-sm text-red-700 dark:text-red-300"></p><div x-show="!showTypes && !searchType" class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-white/80 to-transparent dark:from-gray-800/80" aria-hidden="true"></div></fieldset>
        <div class="mt-4 min-h-11 text-center"><x-button-back type="button" x-show="!showTypes && !searchType" x-on:click="expand('types')" class="min-h-11">Pokaż więcej</x-button-back></div>
    </div>
    <div x-cloak x-show="step === 3">
        <div class="mb-6 flex items-start gap-4">
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-pink-200 to-rose-100 text-2xl dark:from-pink-500/20 dark:to-rose-500/10" aria-hidden="true">📅</div>
            <div class="min-w-0"><p class="text-sm text-gray-500 dark:text-gray-400">Termin e-wniosku</p><h4 class="mt-1 text-2xl font-semibold tracking-tight">Wybierz zakres dat</h4></div>
        </div>
        <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">Przykładowy kalendarz pracownika <strong x-text="person"></strong></p>
        <p x-show="errors.dates" x-text="errors.dates" class="mb-3 text-sm text-red-700 dark:text-red-300"></p><dl class="mb-4 grid grid-cols-2 gap-3">
            @foreach(['Od' => 'start', 'Do' => 'end'] as $label => $field)
                <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50"><dt class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</dt><dd class="mt-1 text-lg font-semibold" x-text="format({{ $field }})"></dd></div>
            @endforeach
        </dl>
        <p class="mb-6 text-sm text-gray-500 dark:text-gray-400" aria-live="polite" x-text="end ? 'Zakres dat wybrany. Kliknij dzień, aby rozpocząć nowy wybór.' : (start ? 'Wybierz ostatni dzień zakresu.' : 'Wybierz pierwszy i ostatni dzień zakresu.')"></p>
        <div class="grid gap-8 border-t border-gray-100 pt-4 lg:grid-cols-2 dark:border-gray-700">
            @foreach([0, 1] as $offset)
                <div @class(['min-w-0', 'hidden md:block' => $offset === 1])>
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h4 class="text-lg font-semibold capitalize" x-text="title({{ $offset }})"></h4>
                        <div class="flex items-center gap-1">
                            @foreach([-1 => 'Poprzedni miesiąc', 1 => 'Następny miesiąc'] as $direction => $label)
                                <button type="button" x-on:click="shift({{ $direction }})" aria-label="{{ $label }}" class="flex h-11 w-11 items-center justify-center rounded-xl text-gray-600 transition-colors hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-300 dark:text-gray-300 dark:hover:bg-gray-700">
                                    <i class="fa-solid {{ $direction === -1 ? 'fa-chevron-left' : 'fa-chevron-right' }} fa-fw" aria-hidden="true"></i>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid grid-cols-7 gap-1 sm:gap-1.5">
                        @foreach(['Pon','Wt','Śr','Czw','Pt','Sob','Ndz'] as $day)<div class="py-2 text-center text-xs text-gray-500 dark:text-gray-400">{{ $day }}</div>@endforeach
                        <template x-for="day in days({{ $offset }})" :key="day.iso">
                            <button type="button" x-on:click="pick(day.iso)" :disabled="day.outside" :aria-label="format(day.iso) + (holidays[day.iso] ? ', ' + holidays[day.iso] : '') + (entry(day.iso) ? ', ' + entry(day.iso).detail : '')" :aria-pressed="!!(start && end && day.iso >= start && day.iso <= end) || day.iso === start" class="leave-pick-day" :class="[day.outside ? 'leave-pick-outside' : '', dayClass(day.iso)]"><span class="text-base font-semibold" x-text="day.number"></span><span x-show="entry(day.iso)" class="mt-1 text-base leading-none" aria-hidden="true" x-text="entry(day.iso)?.type === 'rcp' ? '⏱️' : '🏖️'"></span><span x-show="entry(day.iso)" :title="entry(day.iso)?.detail" class="mt-1 rounded-full px-1 py-0.5 text-[9px] font-semibold leading-tight text-gray-900 sm:text-[10px]" :class="entry(day.iso)?.type === 'rcp' ? 'bg-green-300' : 'bg-pink-300'" x-text="entry(day.iso)?.type === 'rcp' ? 'RCP' : entry(day.iso)?.label"></span><span x-show="holidays[day.iso]" class="mt-1 text-base" aria-hidden="true">🎌</span><span x-show="holidays[day.iso]" class="mt-1 rounded-full bg-rose-300 px-1 py-0.5 text-[10px] font-semibold text-gray-900">ŚUW</span><span class="mt-2 text-[10px]" x-text="day.iso === start ? 'OD' : (day.iso === end ? 'DO' : '')"></span></button>
                        </template>
                    </div>
                </div>
            @endforeach
        </div>
        <div role="group" aria-label="Legenda kalendarza" class="mt-5 flex flex-wrap gap-x-5 gap-y-2 border-t border-gray-100 pt-4 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
            <span class="inline-flex items-center gap-2"><span class="h-3 w-3 rounded bg-green-300" aria-hidden="true"></span>Wybrany zakres</span>
            <span class="inline-flex items-center gap-2"><span class="h-3 w-3 rounded bg-pink-300" aria-hidden="true"></span>E-wniosek</span>
            <span class="inline-flex items-center gap-2"><span aria-hidden="true">⏱️</span>RCP · dzień zajęty</span>
            <span class="inline-flex items-center gap-2"><span class="h-3 w-3 rounded bg-rose-300" aria-hidden="true"></span>Święto</span>
        </div>
    </div>
    <div class="mt-6 flex flex-wrap justify-between gap-3">
        <x-button-back type="button" x-show="step > 1" x-on:click="move(step - 1)" class="min-h-11 gap-2"><i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i> Powrót</x-button-back>
        <x-button-green type="button" x-on:click="step === 3 ? save() : move(step + 1)" :disabled="false" class="ml-auto min-h-11 disabled:cursor-not-allowed disabled:opacity-50"><span x-text="step === 3 ? 'Zapisz' : 'Następny krok'"></span><span x-show="step < 3" class="ml-3" aria-hidden="true"><i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i></span></x-button-green>
    </div>
    <template x-teleport="body">
        <div class="system-font pointer-events-none fixed inset-x-0 top-3 z-[999999] mx-auto w-[300px] max-w-[calc(100%-24px)]" role="status" aria-live="polite">
            <div x-cloak x-show="toast" x-transition.opacity.duration.300ms :class="toastType === 'error' ? 'bg-red-300/75' : 'bg-green-300/75'" class="pointer-events-auto relative flex min-h-16 items-center overflow-hidden rounded py-[15px] pl-[52px] pr-[52px] text-sm text-gray-900 shadow-[0_10px_30px_rgba(17,24,39,0.35)] backdrop-blur-sm">
                <span class="absolute left-[18px] top-1/2 -translate-y-1/2 text-lg" aria-hidden="true">
                    <span x-show="toastType === 'error'"><i class="fa-solid fa-triangle-exclamation fa-fw" aria-hidden="true"></i></span>
                    <span x-show="toastType === 'success'"><i class="fa-solid fa-check fa-fw" aria-hidden="true"></i></span>
                </span>
                <button type="button" x-on:click="toast = false; clearTimeout(toastTimer)" aria-label="Zamknij powiadomienie" class="absolute right-1 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded text-xl hover:opacity-80 focus-visible:ring-2 focus-visible:ring-gray-900"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                <p class="w-full text-center leading-5" x-text="toastMessage"></p>
                <template x-if="toast"><span class="demo-toast-progress absolute bottom-0 left-0 h-1 bg-gray-900/40" aria-hidden="true"></span></template>
            </div>
        </div>
    </template>
    <style>
        .demo-toast-progress { width: 100%; transform-origin: left; animation: demo-toast-countdown 5s linear forwards; }
        @keyframes demo-toast-countdown { to { transform: scaleX(0); } }
        @media (prefers-reduced-motion: reduce) { .demo-toast-progress { animation: none; } }
    </style>
</div>




