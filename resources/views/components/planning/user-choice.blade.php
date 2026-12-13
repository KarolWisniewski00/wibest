@props(['user', 'id', 'keyboard' => false])

<input {{ $attributes->merge([
    'class' => $keyboard ? 'sr-only peer' : 'hidden peer',
    'type' => 'checkbox',
    'id' => $id,
    'value' => $user->id,
]) }} />

<label for="{{ $id }}" class="h-full inline-flex items-center justify-between
    w-full p-4 text-gray-500 bg-white border-2
    border-gray-200 rounded-lg cursor-pointer
    transition-all duration-200
    dark:hover:text-gray-300 dark:border-gray-700
    peer-checked:border-green-300
    hover:text-gray-600 peer-checked:text-gray-600
    hover:bg-gray-50 dark:text-gray-400
    dark:bg-gray-800 dark:hover:bg-gray-700
    dark:peer-checked:text-gray-300
    {{ $keyboard ? 'gap-2 peer-focus-visible:ring-2 peer-focus-visible:ring-green-600 dark:peer-focus-visible:ring-green-300' : '' }}">
    <div class="flex min-w-0 items-center gap-2">
        <x-user-photo :user="$user" />
        <x-user-name :user="$user" />
    </div>
    {{ $slot }}
</label>
