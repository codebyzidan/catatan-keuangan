@props([
    'name',
    'title' => null,
    'maxWidth' => 'md',
    'open' => false,
])

@php
    $width = $maxWidth === 'lg' ? 'sm:max-w-[640px]' : 'sm:max-w-[480px]';
@endphp

<div
    x-data="{ open: @js((bool) $open) }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-end justify-center px-4 py-6 sm:items-center"
    @if ($title) aria-labelledby="modal-{{ $name }}-title" @endif
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="open"
        x-transition.opacity.duration.200ms
        class="absolute inset-0 bg-primary-950/50"
        x-on:click="open = false"
        aria-hidden="true"
    ></div>

    <div
        x-show="open"
        x-trap.noscroll="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 sm:scale-95"
        class="relative w-full {{ $width }} rounded-xl border border-neutral-200 bg-white p-6 shadow-[0_24px_48px_rgba(15,23,42,0.18)] dark:border-primary-800 dark:bg-primary-900"
    >
        <div class="flex items-start justify-between gap-4">
            @if ($title)
                <h2 id="modal-{{ $name }}-title" class="text-lg font-semibold text-neutral-900 dark:text-neutral-100">{{ $title }}</h2>
            @endif

            <button
                type="button"
                x-on:click="open = false"
                class="-m-1 rounded-md p-1 text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-neutral-700 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300 dark:hover:bg-primary-800 dark:hover:text-white"
                aria-label="Tutup dialog"
            >
                <x-ui.icon name="close" class="h-5 w-5" />
            </button>
        </div>

        <div class="mt-4">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
