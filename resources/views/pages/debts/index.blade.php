<x-app-layout>
    <x-slot name="header">Hutang & Piutang</x-slot>

    @php
        $isReceivable = $type === \App\Models\Debt::TYPE_RECEIVABLE;
        $outstanding = $debts->sum(fn ($debt) => $debt->remainingAmount());
        $overdueCount = $debts->filter(fn ($debt) => $debt->isOverdue())->count();
    @endphp

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="inline-flex rounded-md border border-neutral-200 bg-white p-1 dark:border-primary-700 dark:bg-primary-900" role="tablist" aria-label="Jenis kewajiban">
            @foreach ($types as $typeValue => $typeLabel)
                <a
                    href="{{ route('debts.index', ['type' => $typeValue]) }}"
                    @class([
                        'rounded px-3 py-1.5 text-sm font-medium transition-colors',
                        'bg-primary-700 text-white' => $type === $typeValue,
                        'text-neutral-600 hover:bg-neutral-100 dark:text-primary-300 dark:hover:bg-primary-800' => $type !== $typeValue,
                    ])
                    role="tab"
                    @if ($type === $typeValue) aria-selected="true" @endif
                >
                    {{ $typeLabel }}
                </a>
            @endforeach
        </div>

        <x-ui.button :href="route('debts.create', ['type' => $type])">
            <x-ui.icon name="plus" class="h-4 w-4" />
            Tambah {{ $isReceivable ? 'piutang' : 'hutang' }}
        </x-ui.button>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <x-ui.stat :label="$isReceivable ? 'Total piutang belum diterima' : 'Total hutang belum dibayar'" :value="\App\Support\Money::format($outstanding)" :icon="$isReceivable ? 'arrow-down' : 'arrow-up'" />
        <x-ui.stat label="Terlambat" :value="$overdueCount.' item'" icon="clock" />
    </div>

    <x-ui.card :padded="false">
        @if ($debts->isEmpty())
            <x-ui.empty-state
                :title="'Belum ada '.($isReceivable ? 'piutang' : 'hutang')"
                description="Catat kewajiban agar jatuh tempo dan sisa pembayaran terpantau."
                icon="users"
            >
                <x-slot name="action">
                    <x-ui.button :href="route('debts.create', ['type' => $type])">Tambah {{ $isReceivable ? 'piutang' : 'hutang' }}</x-ui.button>
                </x-slot>
            </x-ui.empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-neutral-50 text-xs tracking-wide text-neutral-500 uppercase dark:bg-primary-800 dark:text-primary-300">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left font-medium">{{ $isReceivable ? 'Peminjam' : 'Kreditur' }}</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Pokok</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Dibayar</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Sisa</th>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Jatuh tempo</th>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-primary-800">
                        @foreach ($debts as $debt)
                            <tr class="h-12 hover:bg-neutral-50 dark:hover:bg-primary-800/50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-neutral-900 dark:text-neutral-100">{{ $debt->counterparty }}</p>
                                    @if ($isReceivable)
                                        <p class="text-xs text-neutral-500 dark:text-primary-300">Umur {{ $debt->ageInDays() }} hari</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums text-neutral-600 dark:text-primary-300">{{ \App\Support\Money::format($debt->principal) }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-neutral-600 dark:text-primary-300">{{ \App\Support\Money::format($debt->paidAmount()) }}</td>
                                <td class="px-5 py-3 text-right font-medium tabular-nums text-neutral-900 dark:text-neutral-100">{{ \App\Support\Money::format($debt->remainingAmount()) }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    @if ($debt->due_date)
                                        <span class="{{ $debt->isOverdue() ? 'text-expense' : 'text-neutral-600 dark:text-primary-300' }}">
                                            {{ $debt->due_date->locale('id')->translatedFormat('d M Y') }}
                                        </span>
                                    @else
                                        <span class="text-neutral-400 dark:text-primary-700">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <x-ui.badge :variant="match ($debt->status) {
                                            \App\Models\Debt::STATUS_PAID => 'success',
                                            \App\Models\Debt::STATUS_PARTIAL => 'warning',
                                            default => 'neutral',
                                        }">{{ $debt->statusLabel() }}</x-ui.badge>

                                        @if ($debt->isOverdue())
                                            <x-ui.badge variant="danger">Terlambat</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <x-ui.button :href="route('debts.show', $debt)" variant="ghost" size="sm">Detail</x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</x-app-layout>
