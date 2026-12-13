            @if($running && $start)
                <p class="mt-1 text-3xl font-semibold tabular-nums tracking-tight" x-data="{ started: {{ $start->getTimestamp() * 1000 }}, now: Date.now(), timer: null, init() { this.timer = setInterval(() => this.now = Date.now(), 1000) }, destroy() { clearInterval(this.timer) }, get duration() { const n = Math.max(0, Math.floor((this.now - this.started) / 1000)); return [Math.floor(n / 3600), Math.floor(n % 3600 / 60), n % 60].map(v => String(v).padStart(2, '0')).join(':') } }" x-text="duration">{{ $duration(max(0, now()->timestamp - $start->timestamp)) }}</p>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Praca w toku</p>
            @else
                <p class="mt-1 text-3xl font-semibold tabular-nums tracking-tight">{{ $work_session->time_in_work ?: '—' }}</p>
            @endif
