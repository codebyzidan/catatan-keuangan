@php
    $balanceValue = old('initial_balance', $account ? \App\Support\Money::formatPlain($account->initial_balance) : '');
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <x-ui.input
        name="name"
        label="Nama akun"
        :value="old('name', $account?->name)"
        placeholder="Contoh: BCA, GoPay"
        required
    />

    <x-ui.select
        name="type"
        label="Tipe akun"
        :options="$types"
        :value="old('type', $account?->type ?? 'cash')"
        :placeholder="null"
        required
    />

    <x-ui.input
        name="initial_balance"
        label="Saldo awal"
        :value="$balanceValue"
        inputmode="numeric"
        :disabled="$account !== null"
        :hint="$account ? 'Saldo awal tidak dapat diubah; gunakan penyesuaian saldo.' : 'Boleh negatif untuk kartu kredit.'"
        placeholder="0"
    />

    <div>
        <label for="color-{{ $account?->id ?? 'new' }}" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
            Warna
        </label>
        <input
            id="color-{{ $account?->id ?? 'new' }}"
            type="color"
            name="color"
            value="{{ old('color', $account?->color ?? '#24406B') }}"
            class="mt-1 h-10 w-full cursor-pointer rounded-md border border-neutral-300 bg-white p-1 dark:border-primary-700 dark:bg-primary-950"
        >
        @error('color')
            <p class="mt-1.5 text-xs text-expense dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>
</div>
