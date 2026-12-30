@props([
    'name' => '',
    'options' => [],
    'value' => '',
    'alpineValue' => null,
    'placeholder' => 'Select',
    'autoSubmit' => false,
    'size' => 'default',
])

@php
    $sizeClass = match ($size) {
        'large' => 'w-full rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-4 py-3 text-sm text-zinc-900 dark:text-white',
        'compact' => 'rounded border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-2 py-1.5 text-xs font-bold text-zinc-800 dark:text-zinc-200',
        default => 'w-full rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-2.5 text-sm font-bold text-zinc-800 dark:text-zinc-200',
    };
    $valueJs = $alpineValue ?? \Illuminate\Support\Js::from((string) $value);
@endphp

<div
    {{ $attributes->class(['relative', 'inline-block' => $size === 'compact']) }}
    x-data="uiSelect({ value: {!! $valueJs !!}, options: @js(array_values($options)), placeholder: @js($placeholder), submitOnSelect: @js((bool) $autoSubmit) })"
    x-on:click.outside="open = false"
    x-on:keydown.escape="open = false"
>
    @if($name)
        <input type="hidden" name="{{ $name }}" :value="value">
    @endif
    <button
        type="button"
        x-on:click="open = !open"
        class="{{ $sizeClass }} flex w-full cursor-pointer items-center justify-between gap-3 text-left outline-none transition-all focus:border-red-500 focus:ring-1 focus:ring-red-500"
        :class="open && 'border-red-500 ring-1 ring-red-500'"
    >
        <span x-text="label" class="truncate" :class="value === '' && 'text-zinc-500'"></span>
        <svg class="h-4 w-4 shrink-0 text-zinc-500 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
        </svg>
    </button>
    <div x-show="open" x-cloak class="absolute z-30 mt-2 max-h-60 w-full min-w-full overflow-y-auto rounded-md border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-1 shadow-lg">
        <template x-for="option in options" :key="option.value">
            <button
                type="button"
                x-on:click="choose(option.value)"
                class="block w-full rounded px-3 py-2 text-left text-sm font-bold transition-colors"
                :class="option.value === value ? 'bg-red-600 text-white' : 'text-zinc-800 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                x-text="option.label"
            ></button>
        </template>
    </div>
</div>
