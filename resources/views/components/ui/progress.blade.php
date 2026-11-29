@props(['value' => 0, 'label' => null])

@php
    $percentage = (float) $value;
    $width = max(0, min(100, $percentage));
    $color = $percentage >= 100
        ? 'bg-expense'
        : ($percentage >= 80 ? 'bg-warning' : 'bg-primary-700');
@endphp

<div {{ $attributes }}>
    <div class="h-2 w-full overflow-hidden rounded-full bg-neutral-100 dark:bg-primary-800" role="progressbar" aria-valuenow="{{ $width }}" aria-valuemin="0" aria-valuemax="100">
        <div class="h-2 rounded-full {{ $color }}" style="width: {{ $width }}%"></div>
    </div>

    @if ($label)
        <p class="mt-1 text-xs text-neutral-500 dark:text-primary-300">{{ $label }}</p>
    @endif
</div>
