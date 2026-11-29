@props(['active'])

<div class="mb-6 inline-flex rounded-md border border-neutral-200 bg-white p-1 dark:border-primary-700 dark:bg-primary-900" role="tablist" aria-label="Jenis transaksi">
    <a
        href="{{ route('transactions.create', ['type' => 'expense']) }}"
        @class([
            'rounded px-3 py-1.5 text-sm font-medium transition-colors',
            'bg-primary-700 text-white' => $active === 'expense',
            'text-neutral-600 hover:bg-neutral-100 dark:text-primary-300 dark:hover:bg-primary-800' => $active !== 'expense',
        ])
        role="tab"
        @if ($active === 'expense') aria-selected="true" @endif
    >
        Pengeluaran
    </a>

    <a
        href="{{ route('transactions.create', ['type' => 'income']) }}"
        @class([
            'rounded px-3 py-1.5 text-sm font-medium transition-colors',
            'bg-primary-700 text-white' => $active === 'income',
            'text-neutral-600 hover:bg-neutral-100 dark:text-primary-300 dark:hover:bg-primary-800' => $active !== 'income',
        ])
        role="tab"
        @if ($active === 'income') aria-selected="true" @endif
    >
        Pemasukan
    </a>

    <a
        href="{{ route('transfers.create') }}"
        @class([
            'rounded px-3 py-1.5 text-sm font-medium transition-colors',
            'bg-primary-700 text-white' => $active === 'transfer',
            'text-neutral-600 hover:bg-neutral-100 dark:text-primary-300 dark:hover:bg-primary-800' => $active !== 'transfer',
        ])
        role="tab"
        @if ($active === 'transfer') aria-selected="true" @endif
    >
        Transfer
    </a>
</div>
