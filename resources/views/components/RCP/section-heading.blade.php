@props(['icon', 'subtitle', 'title'])
<div class="flex items-start gap-5">
    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gray-100 text-2xl dark:bg-gray-700" aria-hidden="true">{{ $icon }}</div>
    <div class="min-w-0"><p class="text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</p><h2 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">{{ $title }}</h2></div>
</div>
