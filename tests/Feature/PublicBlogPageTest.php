<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicBlogPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'blog_test',
            'database.connections.blog_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'foreign_key_constraints' => true,
            ],
        ]);

        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });
        (require database_path('migrations/2026_06_05_125322_create_posts_table.php'))->up();

        $this->withoutVite();
    }

    public function test_guest_can_combine_search_date_and_type_filters_across_pages(): void
    {
        foreach (range(1, 9) as $index) {
            Post::forceCreate([
                'title' => "Poradnik numer {$index}",
                'type' => 'Wpis',
                'short_description' => 'Raport RCP 100%',
                'created_at' => now()->subDays(3),
                'content' => [],
            ]);
        }

        foreach ([
            ['title' => 'Raport RCP 100% sprzed roku', 'type' => 'Wpis', 'created_at' => now()->subYear()],
            ['title' => 'Raport RCP 100% z aktualizacji', 'type' => 'Aktualizacja', 'created_at' => now()],
            ['title' => 'Raport RCP 1000', 'type' => 'Wpis', 'created_at' => now()],
        ] as $post) {
            Post::forceCreate($post + ['content' => []]);
        }

        $filters = ['q' => 'RCP 100%', 'type' => 'Wpis', 'period' => 'month', 'sort' => 'oldest'];
        $nextPage = route('blog', $filters + ['page' => 2]);

        $this->get(route('blog', $filters))
            ->assertOk()
            ->assertHeader('Vary', 'X-Requested-With')
            ->assertSeeInOrder(['Poradnik numer 1', 'Poradnik numer 8'])
            ->assertDontSee('Poradnik numer 9')
            ->assertDontSee('sprzed roku')
            ->assertDontSee('z aktualizacji')
            ->assertDontSee('Raport RCP 1000')
            ->assertSee($nextPage . '#blog-results');

        $this->get($nextPage)
            ->assertOk()
            ->assertSee('Poradnik numer 9')
            ->assertDontSee('Poradnik numer 1');

        $this->get($nextPage, ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertHeader('Vary', 'X-Requested-With')
            ->assertSee('data-blog-results-fragment')
            ->assertSee('Poradnik numer 9')
            ->assertDontSee('id="blog-filters"', false);

        $this->get(route('blog', ['q' => 'nieistniejąca fraza']))
            ->assertOk()
            ->assertSee('Brak wpisów pasujących do wyszukiwania')
            ->assertSee('Wyczyść filtry');
    }

    public function test_guest_can_find_a_post_by_title_and_open_its_plain_heading(): void
    {
        $post = Post::create(['title' => 'Jak czytać raporty', 'type' => 'Wpis', 'content' => []]);

        $this->get(route('blog', ['q' => 'czytać raporty']))
            ->assertOk()
            ->assertDontSee('<button type="submit"', false)
            ->assertSeeInOrder([
                '<article class="min-w-0">',
                'href="' . route('blog.show', $post->slug) . '"',
                'aria-labelledby="blog-post-title-' . $post->id . '"',
                '<h3 id="blog-post-title-' . $post->id . '"',
            ], false);

        $response = $this->get(route('blog.show', $post->slug))->assertOk();
        $response->assertDontSee('bg-gradient-to-br')->assertDontSee('bg-[radial-gradient');

        $this->assertMatchesRegularExpression(
            '/<h1 id="public-page-title"\s+class="[^"]*\btext-gray-950\b[^"]*\bdark:text-white\b[^"]*"[^>]*>\s*Jak czytać raporty\s*<\/h1>/u',
            $response->getContent(),
        );
    }
}
