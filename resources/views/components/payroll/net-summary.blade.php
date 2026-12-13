@props(['calculation', 'netAmountClass' => 'text-green-700 dark:text-green-300'])

@php($amounts = $calculation['amounts'])

<dl {{ $attributes->class('mt-5 mb-7 grid gap-5 sm:grid-cols-2 xl:grid-cols-4 [&>div]:rounded-xl [&>div]:bg-gray-50 [&>div]:p-4 dark:[&>div]:bg-gray-700') }}>
    <div>
        <dt class="text-sm text-gray-500 dark:text-gray-400">Wynagrodzenie brutto</dt>
        <dd class="mt-2 text-xl font-semibold">{{ \App\Services\Payroll\Money::display($amounts['cash']) }}</dd>
    </div>
    <div>
        <dt class="text-sm text-gray-500 dark:text-gray-400">Do wypłaty pracownikowi</dt>
        <dd class="mt-2 text-xl font-semibold {{ $netAmountClass }}">{{ \App\Services\Payroll\Money::display($amounts['net']) }}</dd>
    </div>
    <div>
        <dt class="text-sm text-gray-500 dark:text-gray-400">Składki i wpłaty pracodawcy</dt>
        <dd class="mt-2 text-xl font-semibold">{{ $calculation['employer_cost'] === null ? 'Wymaga danych' : \App\Services\Payroll\Money::display($calculation['employer_cost'] - $amounts['cash'] - $amounts['noncash']) }}</dd>
    </div>
    <div>
        <dt class="text-sm text-gray-500 dark:text-gray-400">Całkowity koszt zatrudnienia</dt>
        <dd class="mt-2 text-xl font-semibold">{{ $calculation['employer_cost'] === null ? 'Wymaga danych' : \App\Services\Payroll\Money::display($calculation['employer_cost']) }}</dd>
    </div>
</dl>
