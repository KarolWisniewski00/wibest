@props(['id', 'question'])

<div class="faq-card appearance-none rounded-lg shadow border border-gray-100 dark:border-gray-700 bg-gray-100 outline-none dark:bg-gray-800 dark:text-gray-50 overflow-hidden">
    <button type="button" aria-expanded="false" aria-controls="{{ $id }}"
        class="faq-toggle w-full flex items-center justify-between gap-4 p-4 lg:p-8 text-left focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-green-600">
        <span class="font-semibold text-gray-900 dark:text-white">{{ $question }}</span>
        <span aria-hidden="true" class="toggle-icon shrink-0 transform transition-transform duration-500 motion-reduce:transition-none text-xl text-green-300">+</span>
    </button>
    <div id="{{ $id }}" inert
        class="border-gray-200 dark:border-gray-700 faq-content max-h-0 overflow-hidden transition-all duration-500 ease-in-out motion-reduce:transition-none bg-white dark:bg-gray-800">
        <div class="p-4 lg:p-8 text-gray-600 dark:text-gray-400 text-sm leading-7">
            {{ $slot }}
        </div>
    </div>
</div>
