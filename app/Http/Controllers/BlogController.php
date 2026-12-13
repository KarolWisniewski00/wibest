<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\View;

class BlogController extends Controller
{
    public function publicIndex(Request $request)
    {
        $input = $request->query();
        $search = is_string($input['q'] ?? null) ? mb_substr(trim($input['q']), 0, 120) : '';
        $types = Post::query()->where('type', '<>', '')->distinct()->orderBy('type')->pluck('type');
        $type = $types->containsStrict($input['type'] ?? null) ? $input['type'] : '';
        $period = in_array($input['period'] ?? null, ['month', 'year'], true) ? $input['period'] : '';
        $sort = ($input['sort'] ?? null) === 'oldest' ? 'oldest' : '';

        $query = Post::query()->with('createdBy');

        if ($search !== '') {
            $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';

            $query->where(function ($query) use ($pattern) {
                $query->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("short_description LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        $since = match ($period) {
            'month' => now()->subDays(30),
            'year' => now()->subYear(),
            default => null,
        };

        if ($since) {
            $query->where('created_at', '>=', $since);
        }

        $direction = $sort === 'oldest' ? 'asc' : 'desc';
        $filters = array_filter(
            ['q' => $search, 'type' => $type, 'period' => $period, 'sort' => $sort],
            fn (string $value) => $value !== '',
        );
        $posts = $query->orderBy('created_at', $direction)->orderBy('id', $direction)
            ->paginate(8)->appends($filters)->fragment('blog-results');

        $view = $request->ajax() ? 'blog.results' : 'blog';

        return response()->view($view, compact('posts', 'types', 'filters', 'search', 'type', 'period', 'sort'))
            ->setVary('X-Requested-With');
    }

    /**
     * Pokazuje stronę SEO.
     */
    public function index()
    {
        $blogs = Post::orderBy('created_at', 'desc')
            ->paginate(3);
        return view('admin.blog.index', compact('blogs'));
    }
    public function create()
    {
        return view('admin.blog.create');
    }
    public function store(Request $request)
    {
        $blocks = json_decode($request->content, true);

        // Walidacja JSON
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($blocks)) {
            return back()->withInput()->withErrors(['content' => 'Błąd w formacie JSON.']);
        }

        // ===== SLUG =====
        $slug = Str::slug($request->title);

        $originalSlug = $slug;
        $counter = 1;

        while (Post::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter++;
        }

        // ===== ZAPIS =====
        $post = Post::create([
            'title' => $request->title,
            'slug' => $slug,
            'type' => $request->type,
            'short_description' => $request->short_description,

            'seo_title' => $request->seo_title,
            'seo_description' => $request->seo_description,
            'keywords' => $request->seo_keywords,

            'content' => $blocks,

            'created_user_id' => auth()->id(),
        ]);

        return redirect()
            ->route('setting.blog')
            ->with('success', 'Post zapisany!');
    }
    public function edit(Post $blog)
    {
        return view('admin.blog.edit', compact('blog'));
    }
    public function update(Request $request, Post $blog)
    {
        $blocks = json_decode($request->content, true);

        // ===== WALIDACJA JSON =====
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($blocks)) {
            return back()->withInput()->withErrors(['content' => 'Błąd w formacie JSON.']);
        }

        // ===== SLUG =====
        $slug = Str::slug($request->title);

        $originalSlug = $slug;
        $counter = 1;

        while (
            Post::where('slug', $slug)
            ->where('id', '!=', $blog->id)
            ->exists()
        ) {
            $slug = $originalSlug . '-' . $counter++;
        }

        // ===== UPDATE =====
        $blog->update([
            'title' => $request->title,
            'slug' => $slug,
            'type' => $request->type,
            'short_description' => $request->short_description,

            'seo_title' => $request->seo_title,
            'seo_description' => $request->seo_description,
            'keywords' => $request->seo_keywords,

            'content' => $blocks,
        ]);

        return redirect()
            ->route('setting.blog')
            ->with('success', 'Post zaktualizowany!');
    }
    public function delete(Post $blog)
    {
        $blog->delete();

        return redirect()
            ->route('setting.blog')
            ->with('success', 'Post usunięty!');
    }
    public function get(Request $request)
    {
        $blogs = Post::orderBy('created_at', 'desc')
        ->paginate(3);

        $rows_table = [];
        $rows_list = [];
        foreach ($blogs as $blog) {
            // użyj partiala/komponentu blade który zwraca <tr>...</tr> lub <li>...</li>
            array_push($rows_table, View::make('components.row-blog', ['blog' => $blog])->render());
        }

        return response()->json([
            'data' => $blogs->items(),
            'table' => $rows_table,
            'list' => $rows_list,
            'next_page_url' => $blogs->nextPageUrl(),
        ]);
    }
}
