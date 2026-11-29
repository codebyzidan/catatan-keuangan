<x-app-layout>
    <x-slot name="header">Ubah Transaksi</x-slot>

    @include('pages.transactions._tabs', ['active' => $type])

    <form method="POST" action="{{ route('transactions.update', $transaction) }}">
        @csrf
        @method('PUT')

        @include('pages.transactions._form', [
            'transaction' => $transaction,
            'type' => $type,
            'accounts' => $accounts,
            'categories' => $categories,
            'accountBalances' => $accountBalances,
            'defaultAccount' => $defaultAccount,
            'defaultCategory' => $defaultCategory,
        ])
    </form>
</x-app-layout>
