@php($widePreview = $widePreview ?? false)

<section id="{{ $id }}" @class([
    'grid scroll-mt-24 items-center gap-6 rounded-[2rem] bg-gray-50 px-4 py-7 dark:bg-gray-800/60 sm:p-8',
    'lg:grid-cols-[minmax(0,.8fr)_minmax(0,1.2fr)] lg:gap-10' => !$widePreview,
]) aria-labelledby="{{ $id }}-title">
    <div @class(['lg:flex lg:items-end lg:justify-between lg:gap-8' => $widePreview])>
        <div>
            <h2 id="{{ $id }}-title" class="text-3xl font-black tracking-tight sm:text-4xl">{{ $heading }}</h2>
            <p class="mt-3 text-lg leading-7 text-gray-600 dark:text-gray-300">{{ $description }}</p>
        </div>
        <x-button-link-neutral href="{{ asset('module-raporty/'.$file.'-przyklad.pdf') }}" :download="$downloadName" class="reports-button mt-5 !min-h-11 shrink-0 !whitespace-normal text-sm">
            <i class="fa-solid fa-file-pdf fa-fw mr-2" aria-hidden="true"></i>
            <span>Pobierz przykładowy PDF <span class="sr-only">– {{ $heading }}</span></span>
        </x-button-link-neutral>
    </div>
    <figure class="min-w-0">
        <div class="overflow-hidden rounded-xl bg-white shadow-md ring-1 ring-gray-200 dark:ring-white/15">
            <img src="{{ asset('module-raporty/'.$file.'-podglad.webp') }}" width="{{ $width }}" height="{{ $height }}" loading="lazy" class="block h-auto w-full" alt="{{ $alt }}">
        </div>
        <figcaption class="mt-2 text-sm text-gray-600 dark:text-gray-300">Fragment pliku PDF z przykładowymi danymi.</figcaption>
    </figure>
</section>
