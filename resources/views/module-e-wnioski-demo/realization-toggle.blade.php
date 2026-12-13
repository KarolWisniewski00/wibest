<button type="button" role="switch" aria-checked="false"
    aria-label="Zrealizowano: {{ $request->user->name }}"
    :aria-checked="!!realized[{{ $index }}]"
    @click="realized[{{ $index }}] = !realized[{{ $index }}]"
    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-600">
    <span aria-hidden="true" class="inline-flex h-6 w-11 rounded-full bg-gray-200 p-0.5 transition-colors dark:bg-gray-700"
        :class="realized[{{ $index }}] && '!bg-green-300'">
        <span class="h-5 w-5 rounded-full border border-gray-300 bg-white transition-transform motion-reduce:transition-none"
            :class="realized[{{ $index }}] && 'translate-x-5'"></span>
    </span>
</button>
