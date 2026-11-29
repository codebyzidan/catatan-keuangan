@props([
    'type' => 'success',
    'message' => null,
    'actionLabel' => null,
    'actionUrl' => null,
    'actionMethod' => 'get',
    'dismissible' => true,
])

@php
    $styles = [
        'success' => 'border-income-border bg-income-soft text-income-text',
        'error' => 'border-expense-border bg-expense-soft text-expense-text',
        'warning' => 'border-warning-border bg-warning-soft text-warning-text',
        'info' => 'border-info-border bg-info-soft text-info-text',
    ];

    $icons = [
        'success' => 'check',
        'error' => 'exclamation-triangle',
        'warning' => 'exclamation-triangle',
        'info' => 'information-circle',
    ];

    // DS §7.7: toast dengan aksi bertahan 8 detik, error tetap sampai ditutup.
    $duration = $type === 'error' ? 0 : ($actionLabel ? 8000 : 4000);
@endphp

<div
    x-data="{ show: true }"
    @if ($duration > 0) x-init="setTimeout(() => show = false, {{ $duration }})" @endif
    x-show="show"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 translate-y-2"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg border p-4 shadow-[0_8px_24px_rgba(15,23,42,0.12)] {{ $styles[$type] ?? $styles['info'] }}"
    role="status"
>
    <x-ui.icon :name="$icons[$type] ?? 'information-circle'" class="mt-0.5 h-5 w-5 shrink-0" />

    <div class="min-w-0 flex-1">
        <p class="text-sm font-medium">{{ $message ?? $slot }}</p>

        @if ($actionLabel && $actionUrl)
            @if ($actionMethod === 'get')
                <a href="{{ $actionUrl }}" class="mt-1 inline-block text-sm font-medium underline underline-offset-2">
                    {{ $actionLabel }}
                </a>
            @else
                <form method="POST" action="{{ $actionUrl }}" class="mt-1">
                    @csrf
                    @method($actionMethod)
                    <button type="submit" class="text-sm font-medium underline underline-offset-2">
                        {{ $actionLabel }}
                    </button>
                </form>
            @endif
        @endif
    </div>

    @if ($dismissible)
        <button
            type="button"
            x-on:click="show = false"
            class="-m-1 shrink-0 rounded-md p-1 transition-colors hover:bg-black/5 focus-visible:ring-2 focus-visible:ring-current"
            aria-label="Tutup notifikasi"
        >
            <x-ui.icon name="close" class="h-4 w-4" />
        </button>
    @endif
</div>
