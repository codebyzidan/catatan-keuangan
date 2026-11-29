<x-app-layout>
    <x-slot name="header">Transaksi</x-slot>

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-neutral-500 dark:text-primary-300">
            Default menampilkan bulan berjalan. Filter tersimpan di URL sehingga bisa di-bookmark.
        </p>

        <div class="flex flex-wrap gap-2">
            <x-ui.button :href="route('transfers.create')" variant="secondary">
                Transfer
            </x-ui.button>
            <x-ui.button :href="route('transactions.create')">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Tambah transaksi
            </x-ui.button>
        </div>
    </div>

    <x-ui.card class="mb-6">
        <form method="GET" action="{{ route('transactions.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.input name="from" type="date" label="Dari tanggal" :value="$filters['from']" />
            <x-ui.input name="to" type="date" label="Sampai tanggal" :value="$filters['to']" />

            <x-ui.select
                name="type"
                label="Jenis"
                :options="['' => 'Semua jenis'] + \App\Models\Transaction::TYPES"
                :value="$filters['type']"
                :placeholder="null"
            />

            <x-ui.select
                name="account_id"
                label="Akun"
                :options="['' => 'Semua akun'] + $accounts->pluck('name', 'id')->all()"
                :value="$filters['account_id']"
                :placeholder="null"
            />

            <x-ui.select
                name="category_id"
                label="Kategori"
                :options="['' => 'Semua kategori'] + $categories->pluck('name', 'id')->all()"
                :value="$filters['category_id']"
                :placeholder="null"
            />

            <x-ui.input name="q" label="Kata kunci" :value="$filters['q']" placeholder="Catatan transaksi" />

            <x-ui.input name="min" label="Nominal minimum" :value="$filters['min']" inputmode="numeric" placeholder="0" />
            <x-ui.input name="max" label="Nominal maksimum" :value="$filters['max']" inputmode="numeric" placeholder="0" />

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4">
                <x-ui.button type="submit">
                    <x-ui.icon name="filter" class="h-4 w-4" />
                    Terapkan filter
                </x-ui.button>
                <x-ui.button :href="route('transactions.index')" variant="secondary">Reset</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Pemasukan (filter)" :value="\App\Support\Money::format($subtotals['income'])" icon="arrow-down" />
        <x-ui.stat label="Pengeluaran (filter)" :value="\App\Support\Money::format($subtotals['expense'])" icon="arrow-up" />
        <x-ui.stat label="Kas bersih (filter)" :value="\App\Support\Money::format($subtotals['income'] - $subtotals['expense'])" icon="chart-bar" />
    </div>

    <x-ui.card :padded="false">
        @if ($transactions->isEmpty())
            <x-ui.empty-state
                title="Tidak ada transaksi"
                description="Tidak ada transaksi yang cocok dengan filter. Coba ubah periode atau kata kunci."
                icon="banknotes"
            >
                <x-slot name="action">
                    <x-ui.button :href="route('transactions.index')" variant="secondary">Reset filter</x-ui.button>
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
                            <th scope="col" class="px-5 py-3 text-left font-medium">Jenis</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Nominal</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-primary-800">
                        @foreach ($transactions as $transaction)
                            @continue($transaction->isTransfer() && $transaction->direction === \App\Models\Transaction::DIRECTION_IN)

                            @php
                                $isIncome = $transaction->type === \App\Models\Transaction::TYPE_INCOME;
                                $isExpense = $transaction->type === \App\Models\Transaction::TYPE_EXPENSE;
                                $isTransfer = $transaction->isTransfer();
                                $isAdjustment = $transaction->isAdjustment();
                                $description = $transaction->category?->name
                                    ?? ($isTransfer ? 'Transfer' : $transaction->sourceLabel());
                                $amountPrefix = $isAdjustment || $isTransfer ? '' : ($isIncome ? '+' : ($isExpense ? '-' : ''));
                                $amountClass = $isAdjustment || $isTransfer
                                    ? 'text-neutral-600 dark:text-primary-300'
                                    : ($isIncome ? 'text-income' : 'text-expense');

                                $transferPair = $isTransfer
                                    ? $transferPairs->get($transaction->transfer_group_id)
                                    : null;
                                $sourceAccount = $transferPair?->firstWhere('direction', \App\Models\Transaction::DIRECTION_OUT)?->account?->name
                                    ?? $transaction->account?->name;
                                $destinationAccount = $transferPair?->firstWhere('direction', \App\Models\Transaction::DIRECTION_IN)?->account?->name;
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
                                <td class="px-5 py-3 text-neutral-600 dark:text-primary-300">
                                    @if ($isTransfer)
                                        {{ $sourceAccount }}
                                        <span class="px-1 text-neutral-400" aria-hidden="true">→</span>
                                        {{ $destinationAccount ?? '—' }}
                                    @else
                                        {{ $transaction->account?->name }}
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap items-center gap-1">
                                        @if ($isAdjustment)
                                            <x-ui.badge variant="warning">Penyesuaian</x-ui.badge>
                                        @elseif ($isTransfer)
                                            <x-ui.badge variant="info">Transfer</x-ui.badge>
                                        @elseif ($isIncome)
                                            <x-ui.badge variant="success">Pemasukan</x-ui.badge>
                                        @else
                                            <x-ui.badge variant="danger">Pengeluaran</x-ui.badge>
                                        @endif

                                        @if ($transaction->source !== \App\Models\Transaction::SOURCE_MANUAL && ! $isAdjustment)
                                            <x-ui.badge variant="neutral">{{ $transaction->sourceLabel() }}</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-right font-medium tabular-nums {{ $amountClass }}">
                                    {{ $amountPrefix }}{{ \App\Support\Money::format($transaction->amount) }}
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        @if ($transaction->isEditable())
                                            <x-ui.button :href="route('transactions.edit', $transaction)" variant="ghost" size="sm">
                                                Ubah
                                            </x-ui.button>
                                            <x-ui.button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                x-on:click="$dispatch('open-modal', 'transaction-delete-{{ $transaction->id }}')"
                                            >
                                                Hapus
                                            </x-ui.button>
                                        @elseif ($isTransfer && $transaction->transfer_group_id && $transaction->direction === \App\Models\Transaction::DIRECTION_OUT)
                                            <x-ui.button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                x-on:click="$dispatch('open-modal', 'transfer-delete-{{ $transaction->transfer_group_id }}')"
                                            >
                                                Hapus transfer
                                            </x-ui.button>
                                        @else
                                            <span class="text-xs text-neutral-400 dark:text-primary-700">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-neutral-200 dark:border-primary-800">
                        <tr>
                            <td colspan="4" class="px-5 py-3 text-right text-sm font-medium text-neutral-600 dark:text-primary-300">Subtotal pemasukan</td>
                            <td class="px-5 py-3 text-right text-sm font-semibold tabular-nums text-income">{{ \App\Support\Money::format($subtotals['income']) }}</td>
                            <td></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="px-5 py-3 text-right text-sm font-medium text-neutral-600 dark:text-primary-300">Subtotal pengeluaran</td>
                            <td class="px-5 py-3 text-right text-sm font-semibold tabular-nums text-expense">{{ \App\Support\Money::format($subtotals['expense']) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="border-t border-neutral-200 px-5 py-3 dark:border-primary-800">
                <x-ui.pagination :paginator="$transactions" />
            </div>
        @endif
    </x-ui.card>

    @foreach ($transactions as $transaction)
        @if ($transaction->isEditable())
            <x-ui.modal :name="'transaction-delete-'.$transaction->id" title="Hapus transaksi">
                <p class="text-sm text-neutral-600 dark:text-primary-300">
                    Hapus transaksi
                    <strong class="text-neutral-900 dark:text-neutral-100">
                        {{ $transaction->category?->name ?? $transaction->sourceLabel() }} {{ \App\Support\Money::format($transaction->amount) }}
                    </strong>?
                    Saldo akun dan laporan akan disesuaikan.
                </p>

                <x-slot name="footer">
                    <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'transaction-delete-{{ $transaction->id }}')">
                        Batal
                    </x-ui.button>

                    <form method="POST" action="{{ route('transactions.destroy', $transaction) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger">Ya, hapus</x-ui.button>
                    </form>
                </x-slot>
            </x-ui.modal>
        @endif

        @if ($transaction->isTransfer() && $transaction->transfer_group_id && $transaction->direction === \App\Models\Transaction::DIRECTION_OUT)
            <x-ui.modal :name="'transfer-delete-'.$transaction->transfer_group_id" title="Hapus transfer">
                <p class="text-sm text-neutral-600 dark:text-primary-300">
                    Hapus transfer sebesar
                    <strong class="text-neutral-900 dark:text-neutral-100">{{ \App\Support\Money::format($transaction->amount) }}</strong>?
                    Kedua sisi transaksi akan dihapus dan saldo kedua akun disesuaikan.
                </p>

                <x-slot name="footer">
                    <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'transfer-delete-{{ $transaction->transfer_group_id }}')">
                        Batal
                    </x-ui.button>

                    <form method="POST" action="{{ route('transfers.destroy', $transaction->transfer_group_id) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger">Ya, hapus transfer</x-ui.button>
                    </form>
                </x-slot>
            </x-ui.modal>
        @endif
    @endforeach
</x-app-layout>
