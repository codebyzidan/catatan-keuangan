<x-app-layout>
    <x-slot name="header">{{ $type === 'income' ? 'Catat Pemasukan' : 'Catat Pengeluaran' }}</x-slot>

    @include('pages.transactions._tabs', ['active' => $type])

    <form method="POST" action="{{ route('transactions.store') }}">
        @csrf

        @include('pages.transactions._form', [
            'transaction' => null,
            'type' => $type,
            'accounts' => $accounts,
            'categories' => $categories,
            'accountBalances' => $accountBalances,
            'defaultAccount' => $defaultAccount,
            'defaultCategory' => $defaultCategory,
        ])
    </form>
</x-app-layout>
