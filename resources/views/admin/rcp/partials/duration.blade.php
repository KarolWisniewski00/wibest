            @if($running && $start)
                <p class="mt-1 text-3xl font-semibold tabular-nums tracking-tight" data-rcp-preview-start="{{ $start->getTimestamp() * 1000 }}">{{ $duration(max(0, now()->timestamp - $start->timestamp)) }}</p>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Praca w toku</p>
            @else
                <p class="mt-1 text-3xl font-semibold tabular-nums tracking-tight">{{ $work_session->time_in_work ?: '—' }}</p>
            @endif
