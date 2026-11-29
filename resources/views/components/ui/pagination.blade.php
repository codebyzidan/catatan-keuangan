@props(['paginator'])

@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $from = max(1, min($current - 2, $last - 4));
        $to = min($last, max($current + 2, 5));
    @endphp

    <nav role="navigation" aria-label="Navigasi halaman" {{ $attributes->merge(['class' => 'flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between']) }}>
        <p class="text-sm text-neutral-500 dark:text-primary-300">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
        </p>

        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="flex h-8 w-8 items-center justify-center rounded-md border border-neutral-200 text-neutral-300 dark:border-primary-800 dark:text-primary-700" aria-disabled="true">
                    <x-ui.icon name="chevron-left" class="h-4 w-4" />
                    <span class="sr-only">Halaman sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex h-8 w-8 items-center justify-center rounded-md border border-neutral-200 text-neutral-600 transition-colors hover:bg-neutral-50 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-primary-700 dark:text-neutral-300 dark:hover:bg-primary-800">
                    <x-ui.icon name="chevron-left" class="h-4 w-4" />
                    <span class="sr-only">Halaman sebelumnya</span>
                </a>
            @endif

            @foreach ($paginator->getUrlRange($from, $to) as $page => $url)
                @if ($page === $current)
                    <span aria-current="page" class="flex h-8 min-w-8 items-center justify-center rounded-md bg-primary-700 px-2 text-sm font-medium text-white dark:bg-primary-500">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="flex h-8 min-w-8 items-center justify-center rounded-md border border-neutral-200 px-2 text-sm text-neutral-600 transition-colors hover:bg-neutral-50 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-primary-700 dark:text-neutral-300 dark:hover:bg-primary-800" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex h-8 w-8 items-center justify-center rounded-md border border-neutral-200 text-neutral-600 transition-colors hover:bg-neutral-50 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-primary-700 dark:text-neutral-300 dark:hover:bg-primary-800">
                    <x-ui.icon name="chevron-right" class="h-4 w-4" />
                    <span class="sr-only">Halaman berikutnya</span>
                </a>
            @else
                <span class="flex h-8 w-8 items-center justify-center rounded-md border border-neutral-200 text-neutral-300 dark:border-primary-800 dark:text-primary-700" aria-disabled="true">
                    <x-ui.icon name="chevron-right" class="h-4 w-4" />
                    <span class="sr-only">Halaman berikutnya</span>
                </span>
            @endif
        </div>
    </nav>
@endif
