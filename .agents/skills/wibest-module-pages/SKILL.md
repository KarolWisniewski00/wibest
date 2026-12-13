---
name: wibest-module-pages
description: Twórz i dopracowuj publiczne podstrony modułów WIBEST w tym repozytorium, korzystając z zaakceptowanych stron Planning i e-Wniosków oraz istniejących komponentów panelu. Stosuj do prezentacji modułów, demonstracji interfejsu oraz ich oprawy wizualnej.
---

# Podstrony modułów WIBEST

## Punkt odniesienia

Zaakceptowane referencje to publiczne strony Planning pod ścieżką `/modul-planning` i e-Wniosków pod ścieżką `/modul-e-wnioski`. Planning jest najnowszym zaakceptowanym wzorcem prezentacji grafiku, pracowników i szerokiego tableta. Odczytaj aktualne lokalne źródła odpowiedniej referencji przed projektowaniem. Repozytorium zawiera Laravel 10, Blade, Tailwind CSS 3, Alpine i Livewire. Zachowuj istniejącą typografię oraz komponenty WIBEST.

Najważniejsze pliki znajdują się w katalogu głównym projektu.

- `resources/views/module-e-wnioski.blade.php` zawiera kompozycję strony, nagłówek, stopkę, CTA oraz style oprawy sekcji.
- `resources/views/module-e-wnioski-demo/` zawiera demonstracje tabeli, formularza, szczegółów wniosku, salda urlopu i telefonu.
- `resources/views/components/` i `resources/views/livewire/` zawierają rzeczywiste elementy panelu.
- `resources/views/admin/elements/alerts.blade.php` określa wygląd powiadomień panelu.
- `tests/Feature/PublicERequestsPageTest.php` jest istniejącym testem referencyjnej strony.
- `resources/views/module-planning.blade.php` zawiera kompozycję Planningu i zaakceptowaną oprawę tabeli `planning-hero-preview`.
- `resources/views/module-planning-demo/` zawiera tygodniowy grafik, plan stały i zmienny, listę zespołu, podsumowanie RCP oraz tablet.
- `app/View/PlanningDemo.php` przygotowuje demonstracyjnych pracowników i zmiany dla wybranego miesiąca. `tests/Feature/PublicPlanningPageTest.php` sprawdza także zmianę miesięcy.

Przy tworzeniu innego modułu sprawdź jego rzeczywiste widoki, trasy i komponenty. Przenieś język wizualny strony referencyjnej, a treść, demonstracje i kolejność sekcji dopasuj do funkcji danego modułu.

## Zakres zmian

Przed edycją sprawdź stan Git oraz lokalne instrukcje. Repozytorium może zawierać wiele rozpoczętych zmian użytkownika.

Gdy użytkownik wskazuje zaakceptowany kafelek, tabelę lub formularz i prosi o otoczkę, edytuj zewnętrzny wrapper oraz tło sekcji. Zachowaj źródło i zachowanie wskazanego elementu. Możesz porównać hash jego pliku przed i po pracy.

Przy wąskiej poprawce ogranicz edycję do wskazanego miejsca. Zmiany komponentów współdzielonych powinny zachowywać dotychczasowe zachowanie pozostałych wywołań. Korzystaj z istniejących slotów i parametrów, a potrzebne rozszerzenia wprowadzaj jako opcjonalne.

## Język wizualny

- Zachowuj szerokości kontenerów, odstępy, nagłówki, nawigację i stopkę strony referencyjnej. Dopasuj je do zawartości zamiast wymuszać stałe wysokości.
- Dla e-Wniosków zaakceptowany akcent to `pink-300`, w tym główne CTA na początku i końcu strony. Przy innym module sprawdź jego istniejący akcent i wskazówki użytkownika.
- Oprawa pierwszych sekcji korzysta z klasy `requests-hero-preview`. Ma neutralne tło, zaokrąglenie, delikatny podwójny obrys oraz miękki cień. W nowej stronie wykorzystaj istniejące rozwiązanie lub odpowiednik wynikający z organizacji jej stylów.
- Intensywność koloru w tłach jest niska. Akcent pozostaje czytelny w przyciskach i drobnych elementach.
- Różnicuj sekcje jasnością powierzchni. Trzecia sekcja referencji ma jaśniejsze tło i prostą oprawę.
- Uwzględnij jasny oraz ciemny motyw zgodnie z konfiguracją `darkMode: 'media'`.
- Stosuj rzeczywiste statusy, plakietki ról, awatary i układ danych z panelu. Ikony oraz emoji charakterystyczne dla produktu mogą pozostać częścią rzeczywistych komponentów.
- Długie listy można skracać, z delikatnym gradientem przy dolnej krawędzi i przyciskiem rozwijania. Gradient znika po rozwinięciu.

## Demonstracje produktu

### Ustalenia zaakceptowane dla Planningu

Przy kolejnych poprawkach Planningu zachowuj poniższe decyzje. W innych modułach dobieraj prezentację do ich rzeczywistych widoków.

- Hero korzysta z niebieskiego akcentu. `planning-hero-preview` otacza tabelę lekko niebieską powierzchnią, subtelnym podwójnym obrysem, zaokrągleniami i miękkim cieniem. Tabela pozostaje główną zawartością oprawy.
- Początek demonstracji odtwarza nagłówek panelu „📅 Grafik” oraz nawigację miesięcy. Zachowuj semantyczną hierarchię nagłówków strony.
- Kolumna pracownika korzysta z `team-user-identity`, z awatarem UI Avatars, nazwą, stanowiskiem i rolą. Publiczne dane demonstracyjne nie prowadzą do rzeczywistych kont.
- Zmiana miesiąca aktualizuje daty i przykładowy układ zmian. Dni wolne mogą nie mieć obiektu zmiany. Przykłady planu i RCP wybierają istniejący wpis. Sprawdź miesiące z dniem wolnym na początku prezentowanego tygodnia.
- Dwie linie godzin i dni zmiennego planingu mają biały tekst w ciemnym motywie. Ogranicz tę regułę do prezentacji Planningu.
- Sekcja „Jeden widok. Cały zespół.” prezentuje listę z zakładki Zespół, z pominięciem kolumny danych kontaktowych.
- Podsumowanie RCP pokazuje emoji ⏱️, czas sesji, status, pracownika, normę i bilans dnia według wyglądu panelu. Zaakceptowana karta kończy się po tej części.
- Prezentacja urządzenia to szeroki tablet w orientacji poziomej. Na komputerze ma około dwóch trzecich szerokości układu, z krótkim tekstem obok. Wewnątrz korzysta z uproszczonego grafiku `row-planing-smart`, z małymi kafelkami 🌀 ZMI i 🏢 STA, bez godzin w komórkach.
- Tablet ma nagłówek „📅 Grafik”, bez strzałek i nazwy miesiąca. Zawartość kolumny pracownika i jej nagłówek mają jednakowy odstęp po lewej. Dopasuj szerokości kolumn i skróty do ekranu urządzenia.

Lokalne pliki mogą zawierać zaakceptowane poprawki oczekujące na wdrożenie. Sprawdź stan repozytorium i źródła przed wyborem wersji referencyjnej.

### Zachowanie demonstracji

Pokazuj interfejs zgodny z modułem po zalogowaniu. Preferuj istniejące komponenty i lokalne dane przykładowe. Zachowaj publiczny charakter strony i wyraźnie opisuj zapis demonstracyjny.

Przyciski demonstracyjne powinny mieć widoczny rezultat. Przykładowe akcje działają lokalnie. Podpięcie rzeczywistego zapisu, danych klientów lub działań na serwerze wymaga zakresu wynikającego z bieżącego zadania.

Przy formularzu krokowym stosuj poniższe ustalenia, jeśli demonstracja tego wymaga.

- Kółka kroków zawierają ikony. Łączniki mają odstęp od kółek. Dostępne kroki można kliknąć, a etykiety zachowują styl modułu.
- Wyszukiwanie i rozwijanie list działają na danych demonstracyjnych.
- Animuj wysokość od zmierzonej wartości początkowej do końcowej. W gridach zachowaj `content-start`, przytnij zawartość na czas animacji i usuń wysokość po jej zakończeniu. Zniknięcie przycisku rozwijania powinno zachować stabilność układu.
- Respektuj `prefers-reduced-motion`. Zmiana kroku zachowuje pozycję strony, np. przez `focus({ preventScroll: true })`.
- Wymagane pola pokazują komunikaty walidacyjne. W e-Wnioskach wymagane są użytkownik, rodzaj wniosku i pełny zakres dat. Zapis blokują także kolizje z RCP lub innym wnioskiem na dowolnym dniu zakresu.
- Kalendarze współdzielą zakres. Daty można zaznaczyć w dowolnej kolejności w obu kalendarzach. Zachowaj widoczne wpisy oraz legendę. Oznaczenie zajętości i walidacja zapisu pełnią odrębne funkcje.
- Panel błędów ma zaokrągloną ramę, ikonę ostrzeżenia, separator i listę komunikatów. Fokus po błędzie trafia do panelu.
- Powiadomienia naśladują alerty panelu. Sukces korzysta z `green-300`, błąd z `red-300`. Referencja ma 75% krycia, pozycję u góry na środku, wyśrodkowany tekst, ikonę, zamknięcie i pięciosekundowy pasek postępu.
- Poprawny zapis demonstracyjny resetuje formularz i wyświetla zielone powiadomienie. Błąd zachowuje wprowadzone dane i wyświetla czerwone powiadomienie.

Dane takie jak 20 dni urlopu, konkretne nazwiska i liczba kroków należą do przykładu e-Wniosków. W kolejnych modułach dobierz dane odpowiadające prezentowanej funkcji.

## Weryfikacja i oddanie pracy

Uruchom `npm run build` po zmianach wymagających nowych klas lub zasobów. Wykorzystaj istniejące testy właściwe dla zmiany. Sprawdź widok w przeglądarce przy szerokości telefonu, tabletu i komputera, a przy zmianie kolorów także w ciemnym motywie.

Przy demonstracjach sprawdź normalne wejście przez stronę, interakcje, błędne dane i reset. Upewnij się, że brak poziomego przewijania oraz zasłoniętych kontrolek. Przy animacji obejrzyj również stan pośredni.

Krótko podaj zakres wykonanych zmian, sposób sprawdzenia i istotne ograniczenia demonstracji. Wdrożenie wykonuj dopiero w zakresie autoryzowanym przez użytkownika, zgodnie z instrukcjami projektu.
