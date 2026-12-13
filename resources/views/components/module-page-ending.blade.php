@props(['faqTitle', 'questions', 'ctaTitle', 'ctaDescription', 'accent' => 'green', 'ctaHeadingId' => 'module-cta-heading'])

@php
    [$faqAccent, $ctaSurface] = match ($accent) {
        'pink' => [
            'text-pink-600 dark:text-pink-300',
            'border-pink-200 bg-pink-50 dark:border-pink-300/25 dark:from-pink-400/10',
        ],
        'blue' => [
            'text-blue-600 dark:text-blue-300',
            'border-blue-200 bg-blue-50 dark:border-blue-300/25 dark:from-blue-400/10',
        ],
        default => [
            'text-green-600 dark:text-green-300',
            'border-green-200 bg-green-50 dark:border-green-300/25 dark:from-green-400/10',
        ],
    };
    $registerButton = $accent === 'pink' ? 'button-link-pink' : 'button-link-green';
@endphp

<section id="faq" aria-labelledby="module-faq-heading" class="scroll-mt-24 px-4 py-12 sm:px-8 lg:py-20">
    <div class="mx-auto max-w-3xl">
        <div class="mb-8 text-center">
            <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-gray-200 bg-gray-100 px-4 py-1.5 dark:border-gray-700 dark:bg-gray-800">
                <span class="text-sm" aria-hidden="true">❓</span>
                <span class="text-[0.7rem] font-semibold uppercase tracking-[0.25em] {{ $faqAccent }}">FAQ</span>
            </p>
            <h2 id="module-faq-heading" class="text-balance text-3xl font-black tracking-tight text-gray-900 dark:text-white md:text-5xl">{{ $faqTitle }}</h2>
        </div>
        <x-public-faq-accordion>
            @foreach ($questions as [$question, $answer])
                <x-public-faq-card id="module-faq-answer-{{ $loop->iteration }}" :question="$question">{{ $answer }}</x-public-faq-card>
            @endforeach
        </x-public-faq-accordion>
    </div>
</section>

<section aria-labelledby="{{ $ctaHeadingId }}" class="px-4 pb-12 sm:px-8 lg:pb-20">
    <div class="mx-auto max-w-[85rem] rounded-[2rem] border px-6 py-12 text-center text-gray-950 dark:bg-gray-800 dark:bg-gradient-to-br dark:to-transparent dark:text-gray-100 sm:px-12 sm:py-16 lg:py-20 {{ $ctaSurface }}">
        <h2 id="{{ $ctaHeadingId }}" class="mx-auto max-w-4xl text-balance text-3xl font-black tracking-tight sm:text-5xl">{{ $ctaTitle }}</h2>
        <p class="mx-auto mt-5 max-w-2xl text-lg leading-8 text-gray-700 dark:text-gray-300">{{ $ctaDescription }}</p>
        <div class="mt-8 flex flex-col justify-center gap-3 font-sans sm:flex-row">
            <x-dynamic-component :component="$registerButton" :href="route('register')" class="!min-h-11 justify-center !whitespace-normal text-center motion-reduce:transition-none">Wypróbuj WIBEST za darmo</x-dynamic-component>
            <x-button-link-neutral :href="route('contact')" class="!min-h-11 justify-center !whitespace-normal text-center motion-reduce:transition-none">Porozmawiajmy o wdrożeniu</x-button-link-neutral>
        </div>
    </div>
</section>
