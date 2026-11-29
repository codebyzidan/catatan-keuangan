<x-app-layout>
    <x-slot name="header">Ubah Tagihan Berulang</x-slot>

    <form method="POST" action="{{ route('bills.update', $bill) }}">
        @csrf
        @method('PUT')

        @include('pages.bills._form', [
            'bill' => $bill,
            'accounts' => $accounts,
            'categories' => $categories,
        ])
    </form>
</x-app-layout>
