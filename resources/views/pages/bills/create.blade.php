<x-app-layout>
    <x-slot name="header">Tambah Tagihan Berulang</x-slot>

    <form method="POST" action="{{ route('bills.store') }}">
        @csrf

        @include('pages.bills._form', [
            'bill' => null,
            'accounts' => $accounts,
            'categories' => $categories,
        ])
    </form>
</x-app-layout>
