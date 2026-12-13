@props(['href', 'title', 'description', 'label'])

<div class="mt-6 flex flex-col items-start gap-4 rounded-2xl bg-green-100 p-5 dark:bg-green-500/10">
    <h4 class="text-xl font-bold text-gray-900 dark:text-white">{{ $title }}</h4>
    <p class="text-gray-600 dark:text-gray-300">{{ $description }}</p>
    <a href="{{ $href }}"
        class="system-font inline-flex min-h-11 items-center gap-2 rounded-lg bg-green-300 px-4 py-2 text-sm font-semibold uppercase tracking-widest text-gray-900 transition-colors hover:bg-green-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 dark:focus-visible:outline-green-300 motion-reduce:transition-none">
        {{ $label }}
        <i class="fa-solid fa-arrow-right shrink-0" aria-hidden="true"></i>
    </a>
</div>
