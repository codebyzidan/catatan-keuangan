@php
    $groups = [
        'Utama' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'dashboard', 'active' => 'dashboard'],
            ['label' => 'Transaksi', 'icon' => 'banknotes', 'route' => 'transactions.index', 'active' => 'transactions.*'],
        ],
        'Perencanaan' => [
            ['label' => 'Anggaran', 'icon' => 'chart-pie', 'route' => 'budgets.index', 'active' => 'budgets.*'],
            ['label' => 'Tabungan', 'icon' => 'wallet', 'route' => 'savings.index', 'active' => 'savings.*'],
            ['label' => 'Tagihan', 'icon' => 'clock', 'route' => 'bills.index', 'active' => 'bills.*'],
        ],
        'Kewajiban' => [
            ['label' => 'Hutang/Piutang', 'icon' => 'users', 'route' => 'debts.index', 'active' => 'debts.*'],
        ],
        'Analisis' => [
            ['label' => 'Laporan', 'icon' => 'document-text', 'route' => 'reports.index', 'active' => 'reports.*'],
        ],
    ];

    $visibleGroups = [];

    foreach ($groups as $label => $items) {
        $visibleItems = array_values(array_filter($items, fn (array $item) => Route::has($item['route'])));

        if ($visibleItems !== []) {
            $visibleGroups[$label] = $visibleItems;
        }
    }

    $settings = [
        'label' => 'Pengaturan',
        'icon' => 'cog',
        'route' => 'settings.show',
        'active' => ['settings.*', 'accounts.*', 'categories.*', 'profile.*'],
    ];
@endphp

<aside
    id="app-sidebar"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-40 flex w-[280px] -translate-x-full flex-col bg-primary-800 text-primary-100 lg:w-60 lg:translate-x-0"
    aria-label="Navigasi utama"
>
    <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-primary-700 px-4" :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
        <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}" class="flex items-center gap-3 rounded-md focus-visible:ring-2 focus-visible:ring-primary-300">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-primary-700 text-sm font-semibold text-white">S</span>
            <span class="text-lg font-semibold tracking-tight text-white" :class="collapsed ? 'lg:sr-only' : ''">Saku</span>
        </a>

        <button
            type="button"
            x-on:click="sidebarOpen = false"
            class="rounded-md p-1.5 text-primary-100 transition-colors hover:bg-primary-700 hover:text-white focus-visible:ring-2 focus-visible:ring-primary-300 lg:hidden"
            aria-label="Tutup menu navigasi"
        >
            <x-ui.icon name="close" class="h-5 w-5" />
        </button>
    </div>

    <nav class="flex-1 overflow-x-hidden overflow-y-auto px-3 py-4">
        @foreach ($visibleGroups as $groupLabel => $items)
            <div class="mb-5 last:mb-0">
                <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-primary-300 uppercase" :class="collapsed ? 'lg:sr-only' : ''">
                    {{ $groupLabel }}
                </p>

                <ul class="space-y-1">
                    @foreach ($items as $item)
                        <x-layout.sidebar-link :label="$item['label']" :icon="$item['icon']" :route="$item['route']" :active="$item['active']" />
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    {{-- Tooltip rail dipisah dari area scroll agar tidak memicu scroll horizontal. --}}
    <div
        x-show="collapsed && hoveredLabel"
        x-cloak
        class="pointer-events-none absolute left-[calc(100%+8px)] z-50 -translate-y-1/2 rounded-md bg-primary-950 px-2 py-1 text-xs whitespace-nowrap text-white shadow-lg"
        :style="`top: ${tooltipTop}px`"
        role="tooltip"
    >
        <span x-text="hoveredLabel"></span>
    </div>

    <div class="shrink-0 border-t border-primary-700 p-3">
        <ul>
            @if (Route::has($settings['route']))
                <x-layout.sidebar-link :label="$settings['label']" :icon="$settings['icon']" :route="$settings['route']" :active="$settings['active']" />
            @endif
        </ul>
    </div>
</aside>
