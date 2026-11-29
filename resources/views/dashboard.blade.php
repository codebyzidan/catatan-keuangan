@push('scripts')
    @vite('resources/js/charts.js')
@endpush

<x-app-layout>
    <x-slot name="header">Dashboard</x-slot>

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-neutral-500 dark:text-primary-300">Ringkasan {{ $period->label() }}</p>

        <div class="flex flex-wrap gap-2">
            <x-ui.button :href="route('transfers.create')" variant="secondary">Transfer</x-ui.button>
            <x-ui.button :href="route('transactions.create')">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Catat transaksi
            </x-ui.button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Kekayaan bersih" :value="\App\Support\Money::format($netWorth)" icon="wallet" />
        <x-ui.stat label="Pemasukan bulan ini" :value="\App\Support\Money::format($cashFlow['income'])" icon="arrow-down" />
        <x-ui.stat label="Pengeluaran bulan ini" :value="\App\Support\Money::format($cashFlow['expense'])" icon="arrow-up" />
        <x-ui.stat label="Kas bersih" :value="\App\Support\Money::format($cashFlow['net'])" icon="chart-bar" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2" :padded="false">
            <div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-primary-800">
                <h2 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">Tren 6 bulan</h2>
                <a href="{{ route('reports.index') }}" class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">Lihat laporan</a>
            </div>

            <div class="relative h-72 p-5">
                <canvas
                    data-chart
                    data-chart-config="{{ json_encode($chartConfig) }}"
                    role="img"
                    aria-label="Grafik tren pemasukan dan pengeluaran enam bulan terakhir"
                ></canvas>
            </div>
        </x-ui.card>

        <x-ui.card :padded="false">
            <div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-primary-800">
                <h2 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">Top kategori</h2>
                <a href="{{ route('reports.index', ['tab' => 'category']) }}" class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">Detail</a>
            </div>

            @if ($topCategories->isEmpty())
                <x-ui.empty-state title="Belum ada pengeluaran" description="Top kategori muncul setelah ada transaksi pengeluaran." icon="chart-pie" />
            @else
                <ul class="divide-y divide-neutral-200 dark:divide-primary-800">
                    @foreach ($topCategories as $category)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-neutral-900 dark:text-neutral-100">{{ $category->name }}</p>
                                <p class="text-xs text-neutral-500 dark:text-primary-300">{{ $category->percentage }}% dari pengeluaran</p>
                            </div>
                            <p class="shrink-0 text-sm font-medium tabular-nums text-expense">{{ \App\Support\Money::format($category->amount) }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card :padded="false">
            <div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-primary-800">
                <h2 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">Anggaran bulan ini</h2>
                <a href="{{ route('budgets.index') }}" class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">Kelola</a>
            </div>

            @if ($budgetSummaries->isEmpty())
                <x-ui.empty-state title="Anggaran belum diatur" description="Tetapkan anggaran per kategori untuk memantau pengeluaran." icon="chart-pie">
                    <x-slot name="action">
                        <x-ui.button :href="route('budgets.index')" variant="secondary" size="sm">Atur anggaran</x-ui.button>
                    </x-slot>
                </x-ui.empty-state>
            @else
                <div class="space-y-4 p-5">
                    @foreach ($budgetSummaries as $summary)
                        @php $percentage = (int) round($summary->percentage); @endphp
                        <div>
                            <div class="mb-1 flex items-center justify-between gap-3 text-sm">
                                <span class="truncate font-medium text-neutral-900 dark:text-neutral-100">{{ $summary->category?->name ?? 'Kategori' }}</span>
                                <span class="shrink-0 tabular-nums text-neutral-500 dark:text-primary-300">
                                    {{ \App\Support\Money::format($summary->used) }} / {{ \App\Support\Money::format($summary->budget->amount) }}
                                </span>
                            </div>
                            <x-ui.progress :value="$summary->percentage" :label="$percentage.'% terpakai'" />
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <x-ui.card :padded="false">
            <div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-primary-800">
                <h2 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">Perlu perhatian</h2>
            </div>

            @if ($notifications->isEmpty())
                <x-ui.empty-state title="Tidak ada hal mendesak" description="Peringatan anggaran akan muncul di sini." icon="bell" />
            @else
                <ul class="divide-y divide-neutral-200 dark:divide-primary-800">
                    @foreach ($notifications as $notification)
                        <li class="flex items-start gap-3 px-5 py-3">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-warning-soft text-warning dark:bg-yellow-950">
                                <x-ui.icon name="exclamation-triangle" class="h-4 w-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-neutral-900 dark:text-neutral-100">{{ $notification->title }}</p>
                                <p class="mt-0.5 text-xs text-neutral-500 dark:text-primary-300">{{ $notification->body }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>

    <x-ui.card class="mt-6" :padded="false">
        <div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-primary-800">
            <h2 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">Transaksi terbaru</h2>
            <a href="{{ route('transactions.index') }}" class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">
                Lihat semua
            </a>
        </div>

        @if ($recentTransactions->isEmpty())
            <x-ui.empty-state
                title="Belum ada transaksi"
                description="Mulai catat pengeluaran pertama Anda agar laporan bulan ini terisi."
                icon="banknotes"
            >
                <x-slot name="action">
                    <x-ui.button :href="route('transactions.create')">Catat pengeluaran</x-ui.button>
                </x-slot>
            </x-ui.empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-neutral-50 text-xs tracking-wide text-neutral-500 uppercase dark:bg-primary-800 dark:text-primary-300">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Tanggal</th>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Keterangan</th>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Akun</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-primary-800">
                        @foreach ($recentTransactions as $transaction)
                            @php
                                $isTransfer = $transaction->isTransfer();
                                $isAdjustment = $transaction->isAdjustment();
                                $isIncome = $transaction->type === \App\Models\Transaction::TYPE_INCOME;
                                $description = $transaction->category?->name ?? ($isTransfer ? 'Transfer keluar' : $transaction->sourceLabel());
                                $prefix = $isTransfer || $isAdjustment ? '' : ($isIncome ? '+' : '-');
                                $amountClass = $isTransfer || $isAdjustment ? 'text-neutral-600 dark:text-primary-300' : ($isIncome ? 'text-income' : 'text-expense');
                            @endphp

                            <tr class="h-12 hover:bg-neutral-50 dark:hover:bg-primary-800/50">
                                <td class="px-5 py-3 whitespace-nowrap text-neutral-600 dark:text-primary-300">
                                    {{ $transaction->date->locale('id')->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-neutral-900 dark:text-neutral-100">{{ $description }}</p>
                                    @if ($transaction->note)
                                        <p class="max-w-xs truncate text-xs text-neutral-500 dark:text-primary-300">{{ $transaction->note }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-neutral-600 dark:text-primary-300">{{ $transaction->account?->name }}</td>
                                <td class="px-5 py-3 text-right font-medium tabular-nums {{ $amountClass }}">
                                    {{ $prefix }}{{ \App\Support\Money::format($transaction->amount) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</x-app-layout>
