<x-mail::message>
# Wolne za święto w sobotę

{{ \App\Services\PolishHoliday::name($holiday) }} przypada w sobotę **{{ $holiday->format('d.m.Y') }}**.

Jeśli planujesz odebrać dzień wolny za to święto, wybierz termin do **{{ $holiday->copy()->endOfMonth()->format('d.m.Y') }}** w e-wnioskach WIBEST.

<x-mail::button :url="route('leave.single.create', ['saturday_holiday' => $holiday->toDateString()])">
Wybierz dzień wolny
</x-mail::button>
</x-mail::message>
