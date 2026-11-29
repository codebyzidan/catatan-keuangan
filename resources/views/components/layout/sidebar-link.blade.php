@props(['label', 'icon', 'route', 'active'])

@php
    $isActive = request()->routeIs($active);
@endphp

<li class="group relative">
    <a
        href="{{ route($route) }}"
        @class([
            'relative flex h-10 items-center gap-3 rounded-md px-3 text-sm font-medium transition-colors',
            'bg-primary-700 text-white' => $isActive,
            'text-primary-100 hover:bg-primary-700/60 hover:text-white' => ! $isActive,
        ])
        x-on:focus="if ($event.target.matches(':focus-visible')) { hoveredLabel = $el.dataset.label; tooltipTop = $el.getBoundingClientRect().top + ($el.offsetHeight / 2) }"
        x-on:blur="hoveredLabel = null"
        data-label="{{ $label }}"
        @if ($isActive) aria-current="page" @endif
    >
        @if ($isActive)
            <span class="absolute inset-y-2 left-0 w-[3px] rounded-r bg-primary-300" aria-hidden="true"></span>
        @endif

        <x-ui.icon :name="$icon" class="h-5 w-5 shrink-0" />
        <span class="truncate" :class="collapsed ? 'lg:sr-only' : ''">{{ $label }}</span>
    </a>
</li>
