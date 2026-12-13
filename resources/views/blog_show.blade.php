<!doctype html>
<html lang="pl">

<head>

    @php
        $post = \App\Models\Post::where('slug', $slug)->first();
    @endphp

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="max-image-preview:large" />
    <meta name="twitter:card" content="summary" />
    <meta property="og:locale" content="pl_PL" />
    <meta name="author" content="Karol Wiśniewski">
    <meta http-equiv="X-Ua-Compatible" content="IE=edge">
    <meta property="og:site_name" content="WIBEST RCP – {{ $post->seo_title ?? '' }}" />
    <meta property="og:type" content="article" />
    <meta property="og:url" content="https://wibest.pl" />
    <title>WIBEST RCP – {{ $post->seo_title ?? '' }}</title>
    <meta property="og:title" content="WIBEST RCP – {{ $post->seo_title ?? '' }}" />
    <meta name="twitter:title" content="WIBEST RCP – {{ $post->seo_title ?? '' }}" />
    <meta name="description" content="{{ $post->seo_description ?? '' }}" />
    <meta property="og:description" content="{{ $post->seo_description ?? '' }}" />
    <meta name="twitter:description" content="{{ $post->seo_description ?? '' }}" />
    <meta name="description" content="{{ $post->seo_description ?? '' }}">
    <meta name="keywords" content="{{ $post->seo_keywords ?? '' }}">
    <x-public-site-assets />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        * {
            font-family: "Lato", sans-serif;
        }

        .system-font {
            font-family: Figtree, ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", Segoe UI Symbol, "Noto Color Emoji" !important;
        }
    </style>
    <!--ICON-->
    <link rel="icon" href="{{ asset('wibest_icon_transparent_bg.png') }}" type="image/png">
    <meta property="og:image" content="{{ asset('wibest_icon_transparent_bg.png') }}" />

</head>

<body class="bg-white text-gray-900 dark:bg-gray-900 dark:text-gray-100 transition-colors duration-500">
    <x-public-header />
    @if ($post)
        <x-public-page-hero label="Blog WIBEST" tone="pink" :title="$post->title" :description="$post->short_description" :plain="true" :compact="true" />
    @else
        <x-public-page-hero label="Blog WIBEST" title="Nie znaleziono" accent="wpisu o podanym adresie." tone="pink" :plain="true" :compact="true"
            description="Post, którego szukasz, nie istnieje lub został usunięty." />
    @endif

    <section class="bg-white pb-8 dark:bg-gray-900 lg:pb-24">
        <div class="mx-auto max-w-[85rem] px-4 sm:px-8">
            @if(!$post)
                <div
                    class="appearance-none rounded-lg shadow border border-gray-100 dark:border-gray-700 bg-gray-100 p-4 lg:p-8 outline-none dark:bg-gray-800 dark:text-gray-50">
                    <div class="flex flex-col items-start justify-between gap-4 mb-8">
                        <div class="flex items-center justify-center gap-4 w-full">
                            <x-empty-place />
                        </div>
                    </div>
                </div>
            @else
                <div
                    class=" appearance-none rounded-lg shadow border border-gray-100 dark:border-gray-700 bg-gray-100 p-4 lg:p-8 outline-none dark:bg-gray-800 dark:text-gray-50">
                    <div class="flex flex-col items-start justify-between gap-4 mb-8">
                        <div class="flex items-start justify-between gap-4 w-full">

                            <div
                                class="text-gray-600 dark:text-gray-300 flex justify-start items-center gap-2 font-semibold uppercase tracking-widest">
                                @if ($post->createdBy)
                                    <x-user-photo :user="$post->createdBy" />
                                    <x-user-name :user="$post->createdBy" />
                                @else
                                    WIBEST
                                @endif
                            </div>

                            <span class="my-auto text-sm text-gray-600 dark:text-gray-400">
                                {{ $post->created_at->locale('pl')->diffForHumans() }}
                            </span>

                        </div>
                        <span class="my-auto text-sm text-gray-600 dark:text-gray-400">
                            {{ $post->created_at->locale('pl')->translatedFormat('d F Y') }}
                        </span>
                        @foreach($post->content ?? [] as $block)

                            {{-- HEADING --}}
                            @if($block['type'] === 'heading')
                                <h3 class="text-3xl font-black text-gray-900 dark:text-white leading-tight">
                                    {{ $block['data']['text'] ?? '' }}
                                </h3>
                            @endif

                            {{-- TEXT --}}
                            @if($block['type'] === 'text')
                                <p class="text-gray-600 dark:text-gray-300 mb-4 leading-7">
                                    {{ $block['data']['content'] ?? '' }}
                                </p>
                            @endif

                            @if($block['type'] === 'blade_component')
                                @if($block['data']['name'] === 'RCP')
                                    <div class="flex flex-col items-center justify-center h-full w-full mt-2 md:mr-2">
                                        <span class="text-lg md:text-xl">⏱️</span>
                                        <span
                                            class="px-1 md:px-2 py-0.5 mt-1 rounded-full text-[0.5rem] md:text-xs font-semibold bg-green-300 dark:bg-green-300 text-gray-900 dark:text-gray-900 uppercase tracking-widest">
                                            RCP
                                        </span>
                                    </div>
                                @else
                                @endif
                            @endif
                            @if($block['type'] === 'html')
                                {!! $block['data']['html'] ?? '' !!}
                            @endif

                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
    <x-public-footer class="mt-8 lg:mt-24" />
    @livewireScripts
</body>

</html>
