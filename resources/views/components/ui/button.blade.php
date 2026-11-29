@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'loading' => false,
    'disabled' => false,
])

@php
    $variants = [
        'primary' => 'border border-transparent bg-primary-700 text-white hover:bg-primary-600 active:bg-primary-800 dark:bg-primary-500 dark:hover:bg-primary-400 dark:active:bg-primary-600',
        'secondary' => 'border border-neutral-200 bg-white text-neutral-700 hover:bg-neutral-50 dark:border-primary-700 dark:bg-primary-900 dark:text-neutral-200 dark:hover:bg-primary-800',
        'ghost' => 'border border-transparent text-neutral-600 hover:bg-neutral-100 dark:text-neutral-300 dark:hover:bg-primary-800',
        'danger' => 'border border-transparent bg-expense text-white hover:bg-red-800 active:bg-red-900',
        'link' => 'border border-transparent text-primary-700 underline-offset-4 hover:underline dark:text-primary-300',
    ];

    $sizes = [
        'sm' => 'h-8 px-3 text-sm',
        'md' => 'h-10 px-4 text-sm',
        'lg' => 'h-12 px-5 text-[15px]',
    ];

    $classes = 'inline-flex items-center justify-center gap-2 rounded-md font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 '.
        ($variants[$variant] ?? $variants['primary']).' '.
        ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @disabled($disabled || $loading) {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)
            <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
            </svg>
        @endif
        {{ $slot }}
    </button>
@endif
