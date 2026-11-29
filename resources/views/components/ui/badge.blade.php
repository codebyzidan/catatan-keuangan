@props(['variant' => 'neutral'])

@php
    $variants = [
        'neutral' => 'bg-neutral-100 text-neutral-700 dark:bg-primary-800 dark:text-neutral-200',
        'success' => 'bg-income-soft text-income-text dark:bg-green-950 dark:text-green-200',
        'warning' => 'bg-warning-soft text-warning-text dark:bg-yellow-950 dark:text-yellow-200',
        'danger' => 'bg-expense-soft text-expense-text dark:bg-red-950 dark:text-red-200',
        'info' => 'bg-info-soft text-info-text dark:bg-primary-800 dark:text-primary-200',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium '.($variants[$variant] ?? $variants['neutral'])]) }}>
    {{ $slot }}
</span>
