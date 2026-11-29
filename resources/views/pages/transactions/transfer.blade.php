<x-app-layout>
    <x-slot name="header">Transfer</x-slot>

    @include('pages.transactions._tabs', ['active' => 'transfer'])

    @php
        $defaultFrom = old('from_account_id', $accounts->first()?->id);
        $defaultTo = old('to_account_id', $accounts->skip(1)->first()?->id);
    @endphp

    <form
        method="POST"
        action="{{ route('transfers.store') }}"
        x-data='{
            from: "{{ $defaultFrom }}",
            to: "{{ $defaultTo }}",
            balances: @js($accountBalances),
            format(value) {
                return new Intl.NumberFormat("id-ID").format(value);
            },
            label(id) {
                const value = this.balances[id] ?? 0;
                return (value < 0 ? "-Rp" : "Rp") + this.format(Math.abs(value));
            }
        }'
    >
        @csrf

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-2">
                <x-ui.card title="Detail transfer">
                    <div class="space-y-5">
                        <x-ui.money-input name="amount" label="Nominal" required />

                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-ui.select
                                name="from_account_id"
                                label="Dari akun"
                                :options="$accounts->pluck('name', 'id')->all()"
                                :value="$defaultFrom"
                                :placeholder="null"
                                x-model="from"
                                required
                            />

                            <x-ui.select
                                name="to_account_id"
                                label="Ke akun"
                                :options="$accounts->pluck('name', 'id')->all()"
                                :value="$defaultTo"
                                :placeholder="null"
                                x-model="to"
                                required
                            />
                        </div>

                        <x-ui.input
                            name="date"
                            type="date"
                            label="Tanggal"
                            :value="old('date', now()->toDateString())"
                            :max="now()->toDateString()"
                            required
                        />

                        <x-ui.textarea name="note" label="Catatan" :value="old('note')" rows="3" placeholder="Opsional" />
                    </div>
                </x-ui.card>
            </div>

            <div class="space-y-6">
                <x-ui.card title="Ringkasan">
                    <div class="space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-neutral-500 dark:text-primary-300">Saldo akun asal</span>
                            <span class="font-medium tabular-nums text-neutral-900 dark:text-neutral-100" x-text="label(from)"></span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-neutral-500 dark:text-primary-300">Saldo akun tujuan</span>
                            <span class="font-medium tabular-nums text-neutral-900 dark:text-neutral-100" x-text="label(to)"></span>
                        </div>
                    </div>

                    <p class="mt-4 border-t border-neutral-200 pt-3 text-sm text-neutral-500 dark:border-primary-800 dark:text-primary-300">
                        Transfer tidak mengubah total kekayaan bersih.
                    </p>

                    @if ($accounts->count() < 2)
                        <div class="mt-4 rounded-md border border-warning-border bg-warning-soft p-3 text-sm text-warning-text">
                            Butuh minimal dua akun aktif. <a href="{{ route('accounts.index') }}" class="font-medium underline">Kelola akun</a>.
                        </div>
                    @endif
                </x-ui.card>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <x-ui.button :href="route('transactions.index')" variant="secondary">Batal</x-ui.button>
                    <x-ui.button type="submit" :disabled="$accounts->count() < 2">Simpan transfer</x-ui.button>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
