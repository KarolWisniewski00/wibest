{{-- Markup of the dashboard clock with a browser-only timer. --}}
<div class="rcp-demo"
    x-data="{
        startedAt: null,
        seconds: 0,
        timer: null,
        announcement: '',
        get running() { return this.startedAt !== null },
        get duration() {
            return [Math.floor(this.seconds / 3600), Math.floor(this.seconds / 60) % 60, this.seconds % 60]
                .map(value => String(value).padStart(2, '0')).join(':')
        },
        tick() { this.seconds = Math.floor((Date.now() - this.startedAt) / 1000) },
        playClick() {
            const sound = this.$refs.clickSound;
            sound.currentTime = 0;
            sound.play().catch(() => {});
        },
        start() {
            this.seconds = 0;
            this.startedAt = Date.now();
            this.timer = setInterval(() => this.tick(), 1000);
            this.announcement = 'Rozpoczęto demonstracyjną sesję.';
            this.playClick();
            this.$nextTick(() => this.$refs.stop.focus());
        },
        stop() {
            this.tick();
            this.destroy();
            this.startedAt = null;
            this.announcement = 'Zakończono demonstracyjną sesję. Czas: ' + this.duration;
            this.playClick();
            this.$nextTick(() => this.$refs.start.focus());
        },
        destroy() { clearInterval(this.timer) }
    }">
    <audio x-ref="clickSound" src="{{ asset('sounds/startstop.wav') }}" preload="none"></audio>
    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Panel pracownika · dane demonstracyjne</p>
    <x-widget-display-nav class="rcp-clock-widget grid !w-full grid-cols-1 gap-4 !p-4 sm:!p-6">
        <div class="flex min-w-0 flex-col justify-center gap-4">
            <x-flex-center>
                <x-paragraf-display class="text-md text-gray-600 dark:text-gray-300 md:text-xl">
                    Środa, 2 grudnia
                </x-paragraf-display>
            </x-flex-center>
            <x-flex-center class="rcp-clock-readout">
                <x-paragraf-display class="rcp-clock-digits font-bold !text-gray-900 dark:!text-white"
                    x-text="duration">00:00:00</x-paragraf-display>
            </x-flex-center>
            <div class="inline-flex items-center rounded-full border border-gray-200 bg-gray-100 px-4 py-1.5 dark:border-gray-500/20 dark:bg-gray-500/10 md:mx-auto md:w-fit">
                <span class="relative flex size-3 shrink-0" aria-hidden="true">
                    <span x-show="running" x-cloak class="absolute inline-flex h-full w-full rounded-full bg-green-300 opacity-75 motion-safe:animate-ping"></span>
                    <span class="relative inline-flex size-3 rounded-full" :class="running ? 'bg-green-300' : 'bg-gray-300'"></span>
                </span>
                <span class="mx-auto pl-3 pr-3 text-center text-[0.7rem] font-bold uppercase tracking-[0.25em] text-gray-700 dark:text-gray-300"
                    x-text="running ? 'Jesteś w trakcie pracy' : 'Jesteś poza pracą'">Jesteś poza pracą</span>
            </div>
            <x-flex-center class="flex-col">
                {{-- Stały grafik z zegara na pulpicie pracownika. --}}
                <div class="flex h-fit w-fit flex-row items-center justify-center rounded-2xl text-center transition-colors duration-200">
                    <div class="flex h-full flex-col items-center justify-center">
                        <span class="text-2xl" aria-hidden="true">🏢</span>
                        <span class="mt-1 rounded-full bg-blue-300 px-2 py-0.5 text-[0.6rem] font-bold uppercase tracking-widest text-gray-900">Grafik</span>
                    </div>
                    <div>
                        <div class="mt-2 flex flex-col items-center text-[0.65rem] leading-tight text-gray-800 md:text-sm dark:text-gray-100">
                            <div class="font-semibold uppercase tracking-widest">08:00 – 16:00</div>
                        </div>
                        <p class="mt-2 text-[0.7rem] font-semibold uppercase tracking-wide text-gray-800 dark:text-gray-100">08:00:00</p>
                    </div>
                </div>
            </x-flex-center>
        </div>
        <div class="flex flex-col items-center justify-center">
            <x-button-green type="button" class="w-[179px] !px-8 !py-4 text-2xl"
                x-cloak x-show="!running" x-ref="start" @click="start()">
                <i class="fa-solid fa-play mr-2" aria-hidden="true"></i>Start
            </x-button-green>
            <x-button-red type="button" class="w-[179px] !px-8 !py-4 text-2xl"
                x-cloak x-show="running" x-ref="stop" @click="stop()">
                <i class="fa-solid fa-stop mr-2" aria-hidden="true"></i>Stop
            </x-button-red>
        </div>
    </x-widget-display-nav>
    <p role="status" class="sr-only" x-text="announcement"></p>
</div>
