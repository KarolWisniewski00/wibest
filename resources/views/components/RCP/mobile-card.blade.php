@props(['url', 'record' => null])
<li @if($record) data-rcp-record="{{ $record }}" @endif>
    <div x-data="{ url: {{ \Illuminate\Support\Js::from($url) }} }" tabindex="0"
        @click="if (!$event.target.closest('a, button, input, select, textarea, label, [role=button]')) @if($record)(window.wibestOpenRcpSession || (href => window.location.assign(href)))(url, $el)@else window.location.assign(url)@endif"
        @keydown.enter.self.prevent="@if($record)(window.wibestOpenRcpSession || (href => window.location.assign(href)))(url, $el)@else window.location.assign(url)@endif"
        class="group cursor-pointer text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-500 transition-colors duration-200 h-full block w-full p-4 text-gray-500 bg-white border border-gray-200 rounded-2xl hover:text-gray-600 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 [@media(prefers-color-scheme:light)]:text-gray-600">
        <div class="flex min-w-0 w-full flex-col items-start gap-3 text-xs leading-relaxed">
            {{ $slot }}
        </div>
    </div>
</li>
