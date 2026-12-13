@props(['label', 'title' => null, 'accent' => null, 'description' => null, 'tone' => 'green', 'plain' => false, 'compact' => false])

@php
    [$glow, $badge, $dot, $heading] = match ($tone) {
        'blue' => [
            'from-blue-300/[0.14] dark:from-blue-300/[0.07]',
            'bg-blue-100 text-blue-900 dark:bg-blue-300/15 dark:text-blue-200',
            'bg-blue-500 dark:bg-blue-400',
            'text-blue-300',
        ],
        'pink' => [
            'from-pink-300/[0.14] dark:from-pink-300/[0.07]',
            'bg-pink-100 text-pink-900 dark:bg-pink-300/15 dark:text-pink-200',
            'bg-pink-500 dark:bg-pink-400',
            'text-pink-300',
        ],
        default => [
            'from-green-300/[0.14] dark:from-green-300/[0.07]',
            'bg-green-100 text-green-900 dark:bg-green-300/15 dark:text-green-200',
            'bg-green-500 dark:bg-green-400',
            'text-green-300',
        ],
    };
@endphp

<section aria-labelledby="public-page-title"
    @class(['bg-[radial-gradient(ellipse_at_50%_43%,var(--tw-gradient-stops))] to-transparent to-[62%] ' . $glow => !$plain])>
    <div class="mx-auto max-w-[85rem] px-4 pt-14 sm:px-8 lg:pt-20 {{ $compact ? 'pb-12 lg:pb-16' : 'pb-14 lg:pb-24' }}">
        <div class="mx-auto max-w-4xl text-center">
            <p class="mb-6 inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-bold {{ $badge }}">
                <span class="size-2 shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span>
                {{ $label }}
            </p>
            <h1 id="public-page-title"
                class="text-balance text-4xl font-black leading-[1.05] tracking-tight text-gray-950 [overflow-wrap:anywhere] dark:text-white sm:text-6xl lg:text-7xl"
                style='font-family: "Raleway", sans-serif;'>
                @if (filled($title))
                    {{ $title }}
                @endif
                @if (filled($accent))
                    <span class="{{ $heading }}">{{ $accent }}</span>
                @endif
            </h1>
            @if (filled($description))
                <p class="mx-auto mt-6 max-w-2xl break-words text-lg leading-8 text-gray-600 dark:text-gray-300 sm:text-xl">
                    {{ $description }}
                </p>
            @endif
        </div>
    </div>
</section>
