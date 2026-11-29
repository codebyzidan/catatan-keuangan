@props([
    'label',
    'value',
    'delta' => null,
    'trend' => 'neutral',
    'icon' => null,
])

@php
    $trendClasses = match ($trend) {
        'up' => 'text-income',
        'down' => 'text-expense',
        default => 'text-neutral-500 dark:text-primary-300',
    };
@endphp

<div {{ $attributes->merge(['class' => 'rounded-lg border border-neutral-200 bg-white p-5 dark:border-primary-800 dark:bg-primary-900']) }}>
    <div class="flex items-start justify-between gap-4">
        <p class="text-xs font-medium tracking-wide text-neutral-500 uppercase dark:text-primary-300">{{ $label }}</p>

        @if ($icon)
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-primary-100 text-primary-700 dark:bg-primary-800 dark:text-primary-300">
                <x-ui.icon :name="$icon" class="h-5 w-5" />
            </span>
        @endif
    </div>

    <p class="mt-2 text-2xl font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">{{ $value }}</p>

    @if ($delta)
        <p class="mt-1 flex items-center gap-1 text-xs font-medium {{ $trendClasses }}">
            @if ($trend === 'up')
                <x-ui.icon name="arrow-up" class="h-3.5 w-3.5" />
            @elseif ($trend === 'down')
                <x-ui.icon name="arrow-down" class="h-3.5 w-3.5" />
            @endif
            {{ $delta }}
        </p>
    @endif
</div>
