@props(['clipWithoutScroll' => false])

<div class="pt-[80px] lg:ml-64 transition-all duration-300 ease-in-out">
    <div class="">
        <div class="mx-auto p-4 md:p-8 transition-all duration-300 ease-in-out">
            <div class="bg-white dark:bg-gray-800 shadow rounded-lg {{ $clipWithoutScroll ? 'overflow-clip' : 'overflow-hidden' }}">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
