@props([
    'title' => null,
    'padded' => true,
])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-neutral-200 bg-white dark:border-primary-800 dark:bg-primary-900']) }}>
    @if ($title || isset($actions))
        <div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-primary-800">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">{{ $title }}</h2>
                @endif
                @isset($header)
                    {{ $header }}
                @endisset
            </div>

            @isset($actions)
                <div class="shrink-0">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div class="{{ $padded ? 'p-5' : '' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-neutral-200 px-5 py-3 dark:border-primary-800">
            {{ $footer }}
        </div>
    @endisset
</div>
