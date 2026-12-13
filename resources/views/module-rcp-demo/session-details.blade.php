@if ($session->task || $session->note)
    <div class="mt-3 w-full space-y-3 break-words border-t border-gray-200 pt-3 text-left dark:border-gray-600">
        @if ($session->task)
            <div>
                <p class="mb-1 font-semibold"><span class="mr-1" aria-hidden="true">🎯</span>Zadanie · zaakceptowane</p>
                <p>{{ $session->task }}</p>
            </div>
        @endif
        @if ($session->note)
            <div>
                <p class="mb-1 font-semibold"><span class="mr-1" aria-hidden="true">📝</span>Notatka</p>
                <p>{{ $session->note }}</p>
            </div>
        @endif
    </div>
@endif
