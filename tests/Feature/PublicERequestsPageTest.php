<?php

namespace Tests\Feature;

use Illuminate\Support\Str;
use Tests\TestCase;

class PublicERequestsPageTest extends TestCase
{
    public function test_public_e_requests_page_renders_real_product_sections(): void
    {
        $response = $this->get(route('module.e-wnioski'));

        $response
            ->assertOk()
            ->assertSee('e-Wnioski')
            ->assertSee('bez papierologii')
            ->assertSee('Tak to działa')
            ->assertSee('Złożenie wniosku w trzech krokach.')
            ->assertSee('Widok przełożonego')
            ->assertSee('Termin i wymiar')
            ->assertDontSee('Cały rok 2026')
            ->assertDontSee('Złóż wniosek w im. użytkownika')
            ->assertSee('Zrealizowano')
            ->assertSee('Wybierz użytkownika')
            ->assertSee('Złóż nowy wniosek w imieniu użytkownika')
            ->assertDontSee('26 dni bazowych + 2 zaległe − 8 wykorzystanych = 20 dni pozostałych.')
            ->assertSee('Pokaż wszystkie wnioski')
            ->assertSee('demo-mobile-list')
            ->assertSee('Anna Nowak')
            ->assertSee('urlop wypoczynkowy')
            ->assertDontSee('Lorem ipsum');

        $hero = Str::before(Str::after($response->getContent(), '<section class="requests-hero'), '</section>');
        $head = Str::before(Str::after($hero, '<thead'), '</thead>');

        $this->assertMatchesRegularExpression('/<a [^>]*class="[^"]*\sbg-pink-300\s[^"]*"[^>]*>Wypróbuj WIBEST za darmo<\/a>/', $hero);
        preg_match_all('/<th scope="col"[^>]*>([^<]+)<\/th>/', $head, $columns);
        $this->assertSame(['Pracownik', 'Status', 'Ikona', 'Wniosek', 'Kiedy', 'Zrealizowano'], $columns[1]);
        $this->assertStringNotContainsString('Moje Wnioski', $hero);
        $this->assertStringNotContainsString('Do rozpatrzenia', $hero);
        $this->assertStringNotContainsString('overflow-auto', $hero);
        $this->assertStringNotContainsString('overflow-x-auto', $hero);
    }
}
