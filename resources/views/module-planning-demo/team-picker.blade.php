<x-team-info-card class="planning-app planning-shadow border border-gray-200 dark:border-gray-700">
    <fieldset class="min-w-0" data-planning-team>
        <legend class="mb-2 text-xl font-semibold">Wybierz użytkowników</legend>
        <p id="planning-team-hint" class="mb-5 text-sm leading-6 text-gray-600 dark:text-gray-300">Zaznacz osoby, którym chcesz przypisać tę samą zmianę.</p>
        <ul class="grid gap-3 sm:grid-cols-2" aria-describedby="planning-team-hint">
            @foreach ($users->slice(1) as $user)
                <li class="min-w-0">
                    <x-planning.user-choice :user="$user" :id="'planning-choice-'.$user->id" :keyboard="true" :checked="$loop->first">
                        <span class="planning-selected hidden shrink-0 rounded-full bg-green-300 px-2 py-1 text-xs font-bold text-gray-950" aria-hidden="true"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                    </x-planning.user-choice>
                </li>
            @endforeach
        </ul>
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-medium text-gray-700 dark:text-gray-200" role="status">Wybrane osoby: 1</p>
            <x-button-neutral type="button" class="min-h-11 text-xs disabled:cursor-default disabled:opacity-50" data-clear-team>Wyczyść wybór</x-button-neutral>
        </div>
        <p class="mt-3 text-xs leading-5 text-gray-600 dark:text-gray-400">Przykładowy wybór działa tylko na tej stronie.</p>
    </fieldset>
</x-team-info-card>
