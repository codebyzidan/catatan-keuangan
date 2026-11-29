@push('scripts')
    @vite('resources/js/charts.js')
@endpush

@php
    $tabs = [
        'cashflow' => 'Arus kas',
        'category' => 'Per kategori',
        'account' => 'Per akun',
        'trend' => 'Tren bulanan',
    ];

    $comparison = $summary['comparison'];
    $delta = $comparison['delta'];
    $current = $comparison['current'];
@endphp

<x-app-layout>
    <x-slot name="header">Laporan</x-slot>

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input
                type="month"
                name="period"
                value="{{ $period->key() }}"
                class="h-9 rounded-md border-neutral-300 bg-white px-3 text-sm text-neutral-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:border-primary-700 dark:bg-primary-950 dark:text-neutral-100"
                aria-label="Pilih periode laporan"
            >
            <x-ui.button type="submit" variant="secondary" size="sm">Tampilkan</x-ui.button>
        </form>

        <div class="inline-flex flex-wrap rounded-md border border-neutral-200 bg-white p-1 dark:border-primary-700 dark:bg-primary-900" role="tablist" aria-label="Tampilan laporan">
            @foreach ($tabs as $tabValue => $tabLabel)
                <a
                    href="{{ route('reports.index', ['period' => $period->key(), 'tab' => $tabValue]) }}"
                    @class([
                        'rounded px-3 py-1.5 text-sm font-medium transition-colors',
                        'bg-primary-700 text-white' => $tab === $tabValue,
                        'text-neutral-600 hover:bg-neutral-100 dark:text-primary-300 dark:hover:bg-primary-800' => $tab !== $tabValue,
                    ])
                    role="tab"
                    @if ($tab === $tabValue) aria-selected="true" @endif
                >
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Pemasukan" :value="\App\Support\Money::format($current['income'])" icon="arrow-down" />
        <x-ui.stat label="Pengeluaran" :value="\App\Support\Money::format($current['expense'])" icon="arrow-up" />
        <x-ui.stat label="Kas bersih" :value="\App\Support\Money::format($current['net'])" icon="chart-bar" />
        <x-ui.stat label="Kekayaan bersih" :value="\App\Support\Money::format($summary['netWorth'])" icon="wallet" />
    </div>

    @if ($delta['income'] !== null || $delta['expense'] !== null || $delta['net'] !== null)
        <div class="mt-4 flex flex-wrap gap-4 text-sm text-neutral-500 dark:text-primary-300">
            <span>Perbandingan {{ $period->previous()->label() }}:</span>
            @if ($delta['income'] !== null)
                <span>Pemasukan {{ $delta['income'] > 0 ? '+' : '' }}{{ $delta['income'] }}%</span>
            @endif
            @if ($delta['expense'] !== null)
                <span>Pengeluaran {{ $delta['expense'] > 0 ? '+' : '' }}{{ $delta['expense'] }}%</span>
            @endif
            @if ($delta['net'] !== null)
                <span>Kas bersih {{ $delta['net'] > 0 ? '+' : '' }}{{ $delta['net'] }}%</span>
            @endif
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.card :padded="false" x-data="{ showTable: false }">
                <div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-primary-800">
                    <h2 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">{{ $tabs[$tab] }} · {{ $period->label() }}</h2>

                    <button
                        type="button"
                        x-on:click="showTable = ! showTable"
                        class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-300"
                    >
                        <span x-text="showTable ? 'Lihat grafik' : 'Lihat tabel'">Lihat tabel</span>
                    </button>
                </div>

                <div class="p-5">
                    <div x-show="! showTable" class="relative h-80">
                        <canvas
                            data-chart
                            data-chart-config="{{ json_encode($chartConfig) }}"
                            role="img"
                            aria-label="Grafik {{ $tabs[$tab] }} periode {{ $period->label() }}"
                        ></canvas>
                    </div>

                    <div x-show="showTable" x-cloak>
                        @if ($tab === 'category')
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-neutral-50 text-xs tracking-wide text-neutral-500 uppercase dark:bg-primary-800 dark:text-primary-300">
                                        <tr>
                                            <th class="px-4 py-2 text-left font-medium">Kategori</th>
                                            <th class="px-4 py-2 text-right font-medium">Nominal</th>
                                            <th class="px-4 py-2 text-right font-medium">Porsi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-200 dark:divide-primary-800">
                                        @forelse ($summary['byCategory'] as $row)
                                            <tr>
                                                <td class="px-4 py-2">{{ $row->name }}</td>
                                                <td class="px-4 py-2 text-right tabular-nums">{{ \App\Support\Money::format($row->amount) }}</td>
                                                <td class="px-4 py-2 text-right tabular-nums">{{ $row->percentage }}%</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="px-4 py-6 text-center text-neutral-500 dark:text-primary-300">Belum ada pengeluaran.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @elseif ($tab === 'account')
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-neutral-50 text-xs tracking-wide text-neutral-500 uppercase dark:bg-primary-800 dark:text-primary-300">
                                        <tr>
                                            <th class="px-4 py-2 text-left font-medium">Akun</th>
                                            <th class="px-4 py-2 text-right font-medium">Pemasukan</th>
                                            <th class="px-4 py-2 text-right font-medium">Pengeluaran</th>
                                            <th class="px-4 py-2 text-right font-medium">Kas bersih</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-200 dark:divide-primary-800">
                                        @foreach ($summary['byAccount'] as $row)
                                            <tr>
                                                <td class="px-4 py-2">{{ $row->account->name }}</td>
                                                <td class="px-4 py-2 text-right tabular-nums text-income">{{ \App\Support\Money::format($row->income) }}</td>
                                                <td class="px-4 py-2 text-right tabular-nums text-expense">{{ \App\Support\Money::format($row->expense) }}</td>
                                                <td class="px-4 py-2 text-right tabular-nums">{{ \App\Support\Money::format($row->net) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-neutral-50 text-xs tracking-wide text-neutral-500 uppercase dark:bg-primary-800 dark:text-primary-300">
                                        <tr>
                                            <th class="px-4 py-2 text-left font-medium">Periode</th>
                                            <th class="px-4 py-2 text-right font-medium">Pemasukan</th>
                                            <th class="px-4 py-2 text-right font-medium">Pengeluaran</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-200 dark:divide-primary-800">
                                        @foreach ($summary['trend']['labels'] as $index => $label)
                                            <tr>
                                                <td class="px-4 py-2">{{ $label }}</td>
                                                <td class="px-4 py-2 text-right tabular-nums text-income">{{ \App\Support\Money::format($summary['trend']['income'][$index]) }}</td>
                                                <td class="px-4 py-2 text-right tabular-nums text-expense">{{ \App\Support\Money::format($summary['trend']['expense'][$index]) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Ringkasan periode">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-neutral-500 dark:text-primary-300">Pemasukan</dt>
                        <dd class="font-medium tabular-nums text-income">{{ \App\Support\Money::format($current['income']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-neutral-500 dark:text-primary-300">Pengeluaran</dt>
                        <dd class="font-medium tabular-nums text-expense">{{ \App\Support\Money::format($current['expense']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-neutral-200 pt-3 dark:border-primary-800">
                        <dt class="text-neutral-500 dark:text-primary-300">Kas bersih</dt>
                        <dd class="font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">{{ \App\Support\Money::format($current['net']) }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Catatan">
                <p class="text-sm text-neutral-500 dark:text-primary-300">
                    Transfer antar akun dan penyesuaian saldo tidak dihitung sebagai pemasukan atau pengeluaran.
                    Angka grafik dan tabel memakai sumber data yang sama.
                </p>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
