<div data-blog-results-fragment data-count="{{ $posts->total() }}">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-x-4">
        <h2 id="blog-results-title" tabindex="-1" class="text-2xl font-black tracking-tight sm:text-3xl">
            Wpisy <span class="text-base font-bold tracking-normal text-gray-600 dark:text-gray-400">({{ $posts->total() }})</span>
        </h2>
        @if ($filters)
            <a href="{{ route('blog') }}" data-blog-reset
                class="inline-flex min-h-11 items-center gap-2 rounded text-sm font-bold text-pink-700 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-pink-600 dark:text-pink-300 dark:focus-visible:outline-pink-300">
                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Wyczyść filtry
            </a>
        @endif
    </div>

    @if ($posts->isEmpty())
        <div class="rounded-2xl border border-dashed border-gray-300 px-5 py-12 text-center dark:border-gray-600">
            @if ($posts->total())
                <p class="text-lg font-bold">Brak wpisów na tej stronie</p>
                <a href="{{ route('blog', $filters) }}#blog-results" data-blog-page
                    class="mt-2 inline-flex min-h-11 items-center rounded font-bold text-pink-700 underline dark:text-pink-300">Przejdź do pierwszej strony</a>
            @elseif ($filters)
                <p class="text-lg font-bold">Brak wpisów pasujących do wyszukiwania</p>
                <p class="mt-2 text-gray-600 dark:text-gray-300">Spróbuj wpisać krótszą frazę lub zmień filtry.</p>
            @else
                <p class="text-lg font-bold">Na blogu nie ma jeszcze wpisów</p>
            @endif
        </div>
    @else
        <div class="grid gap-5 md:grid-cols-2 lg:gap-7">
            @foreach ($posts as $post)
                <article class="min-w-0">
                    <a href="{{ route('blog.show', $post->slug) }}" aria-labelledby="blog-post-title-{{ $post->id }}"
                        class="group flex h-full flex-col rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition-colors hover:border-pink-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-pink-600 dark:border-gray-700 dark:bg-gray-800 dark:hover:border-pink-400/70 dark:focus-visible:outline-pink-300 sm:p-7">
                        <div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2">
                            @if (filled($post->type))
                                <span class="rounded-full bg-pink-50 px-3 py-1 text-sm font-bold text-pink-800 [overflow-wrap:anywhere] dark:bg-pink-300/10 dark:text-pink-200">{{ $post->type }}</span>
                            @endif
                            @if ($post->created_at)
                                <time datetime="{{ $post->created_at->toDateString() }}" class="text-sm text-gray-600 dark:text-gray-300">
                                    {{ $post->created_at->locale('pl')->translatedFormat('j F Y') }}
                                </time>
                            @endif
                        </div>

                        <h3 id="blog-post-title-{{ $post->id }}" class="text-2xl font-black leading-tight tracking-tight [overflow-wrap:anywhere] lg:text-3xl">{{ $post->title }}</h3>
                        @if (filled($post->short_description))
                            <p class="mt-3 text-base leading-7 text-gray-600 [overflow-wrap:anywhere] dark:text-gray-300">{{ $post->short_description }}</p>
                        @endif

                        <footer class="mt-auto pt-6">
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-t border-gray-100 pt-4 dark:border-gray-700">
                                <p class="flex min-w-0 items-center gap-2 text-sm font-bold text-gray-700 [overflow-wrap:anywhere] dark:text-gray-200">
                                    @if ($post->createdBy?->profile_photo_url)
                                        <img src="{{ $post->createdBy->profile_photo_url }}" alt="" width="32" height="32" loading="lazy" class="size-8 shrink-0 rounded-full object-cover">
                                    @endif
                                    <span>{{ $post->createdBy?->name ?? 'WIBEST' }}</span>
                                </p>
                                <span class="inline-flex items-center gap-2 text-sm font-bold text-pink-700 group-hover:underline group-focus-visible:underline dark:text-pink-300" aria-hidden="true">
                                    Czytaj więcej <i class="fa-solid fa-arrow-right"></i>
                                </span>
                            </div>
                        </footer>
                    </a>
                </article>
            @endforeach
        </div>

        @if ($posts->hasPages())
            <div class="mt-8" data-blog-pagination>{{ $posts->links() }}</div>
        @endif
    @endif
</div>
