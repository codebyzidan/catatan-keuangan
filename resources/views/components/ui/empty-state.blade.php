@props([
    'title',
    'description' => null,
    'icon' => 'inbox',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-neutral-100 text-neutral-400 dark:bg-primary-800 dark:text-primary-300">
        <x-ui.icon :name="$icon" class="h-6 w-6" />
    </span>

    <h3 class="mt-4 text-base font-semibold text-neutral-900 dark:text-neutral-100">{{ $title }}</h3>

    @if ($description)
        <p class="mt-1 max-w-md text-sm text-neutral-500 dark:text-primary-300">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
