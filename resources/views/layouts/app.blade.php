<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-mobile-reload-scroll />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="search-memory-scope" content="{{ auth()->id() }}:{{ auth()->user()?->company_id }}">

    <!--ICON-->
    <link rel="icon" href="{{ asset('wibest_icon_transparent_bg.png') }}" type="image/png">
    <meta property="og:image" content="{{ asset('wibest_icon_transparent_bg.png') }}" />

    <title>WIBEST RCP</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <!--KW-->
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css' rel='stylesheet' />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://kit.fontawesome.com/e37acf9c2e.js" crossorigin="anonymous"></script>
    <link
        href="https://fonts.googleapis.com/css2?family=Lato:ital,wght@0,100;0,300;0,400;0,700;0,900;1,100;1,300;1,400;1,700;1,900&family=Raleway:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">
    <!-- <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script> -->

    <wireui:scripts />
    <!--<script src="//unpkg.com/alpinejs" defer></script>-->
    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Styles -->
    @livewireStyles

    <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>


    <!-- CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" />
    <!-- JavaScript -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
</head>

<body class="font-sans antialiased bg-gray-100 dark:bg-gray-900">
    <x-banner />

    <div class="min-h-screen">
        @livewire('navigation-menu')

        <!-- Page Content -->
        <main>
            {{ $slot }}
        </main>
    </div>
    <input type="hidden" id="work_start" value="{{ route('api.work.start') }}">
    <input type="hidden" id="work_stop" value="{{ route('api.work.stop') }}">
    <input type="hidden" id="work_sessions" value="{{ route('api.work.session') }}">
    <input type="hidden" id="user_id" value="{{ $user_id }}">
    <input type="hidden" id="company_id" value="{{ $company_id }}">
    <input type="hidden" id="work_sessions_logged_user" value="{{ $work_sessions_logged_user }}">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <input type="hidden" id="work_diagnostics" value="{{ route('api.work.diagnostics') }}">
    <script>
        $(document).ready(function () {
            const locationTimeout = 5000;

            function notifyClock(type, message, title) {
                window.toastr?.[type](message, title, {
                    escapeHtml: true,
                    timeOut: type === 'success' ? 5000 : 7000,
                    toastClass: type === 'warning' ? 'toast rcp-clock-warning' : 'toast',
                });
            }

            function getLocation(type) {
                return new Promise(resolve => {
                    let finished = false;
                    const messages = {
                        1: 'Brak zgody na dostęp do lokalizacji.',
                        2: 'Urządzenie nie udostępniło lokalizacji.',
                        3: 'Nie udało się ustalić lokalizacji w ciągu 5 sekund.',
                    };
                    const timeout = setTimeout(() => finish(null, messages[3]), locationTimeout);

                    function finish(position, warning) {
                        if (finished) {
                            return;
                        }
                        finished = true;
                        clearTimeout(timeout);
                        $('#locationWrapper' + type).toggleClass('hidden', !position);
                        if (!position) {
                            $('#locationWidget').text(warning);
                            $('#locationGeo' + type + ', #locationAcc' + type).text('');
                            resolve({ lat: null, lon: null, warning });
                            return;
                        }

                        const { latitude: lat, longitude: lon, accuracy } = position.coords;
                        $('#locationWidget').text("Szerokość: " + lat + "\nDługość: " + lon + "\nDokładność: " + Math.round(accuracy) + " metrów");
                        $('#locationGeo' + type).text(lat + ", " + lon);
                        $('#locationAcc' + type).text(Math.round(accuracy) + " m");
                        resolve({ lat, lon });
                    }

                    if (!window.isSecureContext) {
                        finish(null, 'Dostęp do lokalizacji wymaga połączenia HTTPS.');
                        return;
                    }
                    if (!navigator.geolocation) {
                        finish(null, 'Przeglądarka nie udostępnia lokalizacji.');
                        return;
                    }

                    try {
                        navigator.geolocation.getCurrentPosition(
                            position => finish(position),
                            error => finish(null, messages[error.code] ?? 'Nie udało się pobrać lokalizacji.'),
                            { timeout: locationTimeout }
                        );
                    } catch {
                        finish(null, 'Przeglądarka nie udostępnia lokalizacji.');
                    }
                });
            }
            class WorkSessions {
                constructor() {
                    const self = this;
                    self.timerInterval = null; // Zmienna do przechowywania interwału
                    self.elapsedSeconds = 0; // Licznik sekund
                    self.workStart = $('#work_start').val(); // Adres do rozpoczęcia pracy
                    self.workStop = $('#work_stop').val(); // Adres do zakończenia pracy
                    self.workSessions = $('#work_sessions').val(); // Adres do sesji pracy
                    self.userId = $('#user_id').val(); // Id użytkownika
                    self.companyId = $('#company_id').val(); // Id firmy
                    self.session_id = null; // Id sesji
                    self.session_status = false; // Status sesji
                    self.work_session_start_time = null;
                    self.work_session_stop_time = null;
                    self.statusRequest = null;
                    self.statusRefreshPending = false;
                    self.statusSyncCallbacks = [];
                    self.clockBusy = false;
                    self.diagnosticsUrl = $('#work_diagnostics').val();
                    self.clockNoteUrl = @json(route('rcp.work-session.update.note', ['work_session' => '__WORK_SESSION_ID__']));
                }
                // Funkcja do liczenia czasu
                counting() {
                    $('#clock_info').text("Obliczanie czasu pracy...");
                    $('#statusText')
                        .text("Obliczanie czasu pracy")
                        .addClass('text-gray-700 dark:text-gray-300')
                        .removeClass('text-green-700 dark:text-green-300');
                    $('#statusPing')
                        .addClass('bg-gray-300')
                        .removeClass('bg-green-300')
                        .removeClass('hidden');
                    $('#statusDot')
                        .addClass('bg-gray-300')
                        .removeClass('bg-green-300');
                    $('#statusWrapper')
                        .addClass('bg-gray-100 dark:bg-gray-500/10 border-gray-200 dark:border-gray-500/20')
                        .removeClass('bg-green-100 dark:bg-green-500/10 border-green-200 dark:border-green-500/20');
                    const self = this;
                    clearInterval(self.timerInterval);
                    self.timerInterval = null;
                    $('#timerWidget, #timer').text(self.formatTime(self.elapsedSeconds));
                    self.timerInterval = setInterval(() => {
                        const startedAt = new Date(String(self.work_session_start_time).replace(" ", "T"));
                        self.elapsedSeconds = Number.isNaN(startedAt.getTime())
                            ? self.elapsedSeconds + 1
                            : Math.max(0, Math.floor((Date.now() - startedAt.getTime()) / 1000));
                        $('#timerWidget').text(self.formatTime(self.elapsedSeconds));
                        $('#timer').text(self.formatTime(self.elapsedSeconds));
                    }, 1000);

                    if (self.work_session_start_time) {
                        $('#startTimeWidget').text(new Date(String(self.work_session_start_time).replace(" ", "T")).toLocaleTimeString("pl-PL"));
                    }
                    if (self.work_session_stop_time) {
                        $('#stopTimeWidget').text(self.work_session_stop_time.split(" ")[1]);
                    }



                    $('#startButtonWidget').addClass('hidden');
                    $('#stopButtonWidget').removeClass('hidden');
                    $('#startButton').addClass('hidden');
                    $('#stopButton').removeClass('hidden');

                    $('#loaderTimerWidget').addClass('hidden');
                    $('#loaderLocationWidget').addClass('hidden');
                    $('#locationWidget').removeClass('hidden');
                    $('#loaderClockWidget').addClass('hidden');
                    $('#timerWidget').removeClass('hidden');

                    $('#loaderTimer').addClass('hidden');
                    $('#loaderClock').addClass('hidden');
                    $('#timer').removeClass('hidden');
                    $('#clock_info').text("");
                    $('#statusText')
                        .text("Jesteś w trakcie pracy")
                        .removeClass('text-gray-700 dark:text-gray-300')
                        .addClass('text-green-700 dark:text-green-300');
                    $('#statusPing')
                        .removeClass('bg-gray-300')
                        .removeClass('hidden')
                        .addClass('bg-green-300');
                    $('#statusDot')
                        .removeClass('bg-gray-300')
                        .addClass('bg-green-300');
                    $('#statusWrapper')
                        .removeClass('bg-gray-100 dark:bg-gray-500/10 border-gray-200 dark:border-gray-500/20')
                        .addClass('bg-green-100 dark:bg-green-500/10 border-green-200 dark:border-green-500/20');
                }

                stopped() {
                    clearInterval(this.timerInterval);
                    this.timerInterval = null;
                    this.elapsedSeconds = 0;
                    this.session_id = null;
                    this.session_status = false;
                    this.work_session_start_time = null;
                    $('#timerWidget, #timer').text(this.formatTime(0));
                    $('#clock_info').text('');
                    this.setClockStatus('Jesteś poza pracą', false);
                    $('#stopButtonWidget, #stopButton, #loaderTimerWidget, #loaderLocationWidget, #loaderClockWidget, #loaderTimer, #loaderClock, #clockNoteWrapper').addClass('hidden');
                    $('#startButtonWidget, #startButton, #timerWidget, #timer, #locationWidget').removeClass('hidden');
                    $('#clockNoteForm').attr('action', this.clockNoteUrl.replace('/__WORK_SESSION_ID__', ''));
                }

                setClockStatus(message, pending = true) {
                    $('#statusText').text(message)
                        .addClass('text-gray-700 dark:text-gray-300')
                        .removeClass('text-green-700 dark:text-green-300');
                    $('#statusPing, #statusDot').addClass('bg-gray-300').removeClass('bg-green-300');
                    $('#statusPing').toggleClass('hidden', !pending);
                    $('#statusWrapper')
                        .addClass('bg-gray-100 dark:bg-gray-500/10 border-gray-200 dark:border-gray-500/20')
                        .removeClass('bg-green-100 dark:bg-green-500/10 border-green-200 dark:border-green-500/20');
                }

                started(response) {
                    this.session_id = response.work_session_id;
                    this.session_status = response.work_session_status;
                    this.work_session_start_time = response.work_session_start_time;
                    const startedAt = new Date(String(this.work_session_start_time).replace(' ', 'T')).getTime();
                    this.elapsedSeconds = Number.isFinite(startedAt)
                        ? Math.max(0, Math.floor((Date.now() - startedAt) / 1000))
                        : 0;
                    this.counting();
                    $('#clockNoteWrapper').removeClass('hidden');
                    $('#clockNoteForm').attr('action', this.clockNoteUrl.replace('__WORK_SESSION_ID__', this.session_id));
                }

                // Odczyt stanu nie powinien nadpisać trwającej operacji w żadnym zegarze.
                updateWidgetWorkSession(silent = false, ensureFresh = false, onSynchronized = null) {
                    if (typeof onSynchronized === 'function') {
                        this.statusSyncCallbacks.push(onSynchronized);
                    }
                    if (this.clockBusy || this.statusRequest) {
                        this.statusRefreshPending ||= ensureFresh;
                        return this.statusRequest;
                    }

                    if (!silent) {
                        $('#clock_info').text('Ładowanie obecnej sesji pracy...');
                        this.setClockStatus('Ładowanie sesji pracy');
                    }
                    $('#planingWrapper').removeClass('hidden');
                    $('#loaderPlaningWrapper').addClass('hidden');

                    let requestSucceeded = false;
                    this.statusRequest = $.ajax({
                        url: this.workSessions,
                        type: 'GET',
                        dataType: 'json',
                        timeout: 10000,
                        success: response => {
                            if (this.clockBusy || this.statusRefreshPending) {
                                return;
                            }
                            if (response.message === 'W trakcie pracy') {
                                this.started(response);
                            } else if (['Brak aktywnej sesji pracy', 'Brak sesji pracy'].includes(response.message)) {
                                this.stopped();
                            } else {
                                return;
                            }
                            requestSucceeded = true;
                        },
                        error: () => {
                            if (!silent && !this.clockBusy) {
                                this.stopped();
                                this.setClockStatus('Nie udało się odczytać stanu zegara', false);
                            }
                        },
                        complete: () => {
                            this.statusRequest = null;
                            if (this.clockBusy) {
                                return;
                            }
                            if (this.statusRefreshPending) {
                                this.statusRefreshPending = false;
                                this.updateWidgetWorkSession(true);
                                return;
                            }

                            const callbacks = this.statusSyncCallbacks.splice(0);
                            if (requestSucceeded) {
                                callbacks.forEach(callback => callback());
                            }
                        },
                    });

                    return this.statusRequest;
                }

                reportClockIssue(action, code, requestId, canRetry = true) {
                    $.ajax({
                        url: this.diagnosticsUrl,
                        type: 'POST',
                        timeout: 10000,
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        data: { action, code, clock_request_id: requestId },
                    }).fail(xhr => {
                        if (canRetry && xhr.status === 0 && !navigator.onLine) {
                            window.addEventListener('online', () => this.reportClockIssue(action, code, requestId, false), { once: true });
                        }
                    });
                }

                async submitClock(action) {
                    if (this.clockBusy) {
                        return;
                    }

                    this.clockBusy = true;
                    const clockButtons = $('#startButton, #startButtonWidget, #stopButton, #stopButtonWidget');
                    const isStart = action === 'start';
                    const actionTitle = isStart ? 'Rozpoczęto pracę' : 'Zakończono pracę';
                    const requestId = Array.from(crypto.getRandomValues(new Uint32Array(4)),
                        value => value.toString(16).padStart(8, '0')).join('');
                    const headers = {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'X-Request-ID': requestId,
                    };
                    const socketId = window.Echo?.socketId?.();
                    if (socketId) {
                        headers['X-Socket-ID'] = socketId;
                    }

                    clockButtons.prop('disabled', true).addClass('hidden');
                    $('#loaderTimerWidget, #loaderTimer').removeClass('hidden');
                    $('.rcp-clock-controls').attr('aria-busy', 'true');
                    let stage = 'Pobieranie lokalizacji';
                    this.setClockStatus(stage);
                    const slowTimer = setTimeout(() => {
                        notifyClock('warning', stage + '.', 'Zapis trwa dłużej');
                        this.reportClockIssue(action, 'slow_response', requestId);
                    }, 60000);

                    const location = await getLocation(isStart ? 'Start' : 'Stop');
                    stage = 'Oczekiwanie na potwierdzenie zapisu przez serwer';
                    this.setClockStatus(stage);

                    let shouldSync = false;
                    $.ajax({
                        url: isStart ? this.workStart : this.workStop,
                        type: 'POST',
                        headers,
                        timeout: 75000,
                        data: { name: 'Widget', lat: location.lat, lon: location.lon },
                        dataType: 'json',
                        success: response => {
                            if (response?.saved !== true) {
                                shouldSync = true;
                                this.showClockFailure(action, { status: 200 }, 'parsererror', requestId);
                                return;
                            }

                            notifyClock('success', 'Sesja i zdarzenie zostały zapisane w bazie danych.', actionTitle);
                            const warnings = response.warnings ?? [];
                            for (const warning of warnings) {
                                const message = warning.code === 'location_missing'
                                    ? (location.warning ?? warning.message)
                                    : warning.message;
                                notifyClock('warning', message, 'Zapisano z ostrzeżeniem');
                            }
                            const realtimeConnection = window.Echo?.connector?.pusher?.connection;
                            if (realtimeConnection?.state !== 'connected' && !warnings.some(warning => warning.code === 'realtime_unavailable')) {
                                notifyClock('warning', 'Przeglądarka nie ma połączenia z synchronizacją zegara (Reverb).', 'Zapisano z ostrzeżeniem');
                                this.reportClockIssue(action, 'realtime_disconnected', requestId);
                            }

                            if (isStart) {
                                this.started(response);
                            } else {
                                this.stopped();
                                $('#clockNoteForm .ql-editor').html('');
                            }

                            $('#loaderTotalDay').height($('#totalDay').height()).removeClass('hidden');
                            $('#totalDay').addClass('hidden');
                            const clockClickSound = new Audio('{{ asset('sounds/startstop.wav') }}');
                            clockClickSound.play()?.catch(() => {});
                        },
                        error: (xhr, status) => {
                            shouldSync = true;
                            this.showClockFailure(action, xhr, status, requestId);
                        },
                        complete: () => {
                            clearTimeout(slowTimer);
                            this.clockBusy = false;
                            clockButtons.prop('disabled', false);
                            $('.rcp-clock-controls').attr('aria-busy', 'false');
                            if (shouldSync) {
                                if (this.session_id) {
                                    this.counting();
                                } else {
                                    this.stopped();
                                }
                            }
                            if (shouldSync || this.statusRefreshPending) {
                                this.statusRefreshPending = false;
                                this.updateWidgetWorkSession(true, true);
                            }
                        },
                    });
                }

                showClockFailure(action, xhr, status, requestId) {
                    const response = xhr.responseJSON;
                    if (response?.code === 'save_failed') {
                        notifyClock('error', response.message, 'Błąd zapisu czasu pracy');
                        return;
                    }
                    if (['clock_conflict', 'save_unconfirmed'].includes(response?.code)) {
                        notifyClock('warning', response.message, 'Zegar RCP');
                        return;
                    }

                    const messages = {
                        401: 'Zaloguj się ponownie, aby zapisać czas pracy.',
                        419: 'Sesja logowania wygasła. Odśwież stronę i zaloguj się ponownie.',
                        422: 'Serwer odrzucił dane zegara. Spróbuj ponownie.',
                        429: 'Zbyt wiele prób zapisu. Spróbuj ponownie za chwilę.',
                    };
                    if (messages[xhr.status]) {
                        notifyClock('warning', messages[xhr.status], 'Zegar RCP');
                        return;
                    }

                    const failure = status === 'timeout' ? 'response_timeout'
                        : xhr.status === 0 ? 'network_error'
                        : 'unexpected_response';
                    const reasons = {
                        response_timeout: 'Serwer nie potwierdził zapisu w wyznaczonym czasie.',
                        network_error: 'Utracono połączenie z serwerem podczas zapisu.',
                        unexpected_response: 'Serwer zwrócił nieoczekiwaną odpowiedź.',
                    };
                    notifyClock('warning', reasons[failure] + ' Sprawdzamy stan zegara.', 'Brak potwierdzenia zapisu');
                    this.reportClockIssue(action, failure, requestId);
                }
                // Funkcja do aktualizacji daty
                updateTodayDate() {
                    const self = this;
                    const days = ["Ndz", "Pon", "Wt", "Śr", "Czw", "Pt", "Sob"];
                    const daysWidget = ["Niedziela", "Poniedziałek", "Wtorek", "Środa", "Czwartek", "Piątek", "Sobota"];
                    const months = ["sty", "lut", "mar", "kwi", "maj", "cze", "lip", "sie", "wrz", "paź", "lis", "gru"];
                    const monthsWidget = ["stycznia", "lutego", "marca", "kwietnia", "maja", "czerwca", "lipca", "sierpnia", "września", "października", "listopada", "grudnia"];
                    const today = new Date();
                    const formattedDateWidget = `${daysWidget[today.getDay()]} ${today.getDate()} ${monthsWidget[today.getMonth()]} ${today.getFullYear()}`;
                    const formattedDate = `${days[today.getDay()]} ${today.getDate()} ${months[today.getMonth()]}`;
                    $('.dateWidget').text(formattedDateWidget);
                    $('#date').text(formattedDate);
                    $('#loaderDateWidget').addClass('hidden');
                    $('#loaderDate').addClass('hidden');
                }

                // Funkcja do formatowania czasu
                formatTime(seconds) {
                    const self = this;
                    const hrs = String(Math.floor(seconds / 3600)).padStart(2, '0');
                    const mins = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
                    const secs = String(seconds % 60).padStart(2, '0');
                    return `${hrs}:${mins}:${secs}`;
                }

                // Funkcja do uruchomienia
                run() {
                    const self = this;
                    self.updateTodayDate();
                    self.updateWidgetWorkSession();
                    window.wibestInstallRcpRealtime?.({
                        echo: window.Echo,
                        userId: self.userId,
                        sync: onSynchronized => self.updateWidgetWorkSession(true, true, onSynchronized),
                        onRemoteChange: event => {
                            if (event.status === 'W trakcie pracy') {
                                toastr.success(
                                    'Zegar RCP został uruchomiony na innym urządzeniu.',
                                    'Rozpoczęto pracę'
                                );
                            } else if (event.status === 'Praca zakończona') {
                                toastr.success(
                                    'Zegar RCP został zatrzymany na innym urządzeniu.',
                                    'Zakończono pracę'
                                );
                            }
                        },
                    });

                    $('#startButton, #startButtonWidget').on('click', () => self.submitClock('start'));
                    $('#stopButton, #stopButtonWidget').on('click', () => self.submitClock('stop'));
                }
            }

            // Main
            const workSessions = new WorkSessions();
            const previewTimer = document.querySelector('[data-rcp-preview-start]');
            if (previewTimer) {
                const startedAt = Number(previewTimer.dataset.rcpPreviewStart);
                const updatePreviewTimer = () => {
                    const elapsed = Math.max(0, Math.floor((Date.now() - startedAt) / 1000));
                    previewTimer.textContent = workSessions.formatTime(elapsed);
                };
                updatePreviewTimer();
                setInterval(updatePreviewTimer, 1000);
            }
            workSessions.run();
        });
    </script>
    @stack('modals')

    @livewireScripts
</body>

</html>
