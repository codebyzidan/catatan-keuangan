@php
    $isIncome = $type === \App\Models\Transaction::TYPE_INCOME;
    $dateValue = old('date', $transaction?->date?->toDateString() ?? now()->toDateString());
    $selectedAccount = old('account_id', $defaultAccount);
    $selectedCategory = old('category_id', $defaultCategory);
@endphp

<div
    class="grid gap-6 lg:grid-cols-3"
    x-data='{
        accountId: "{{ $selectedAccount }}",
        balances: @js($accountBalances),
        get currentBalance() {
            return this.balances[this.accountId] ?? 0;
        },
        get balanceLabel() {
            const value = this.currentBalance;
            return (value < 0 ? "-Rp" : "Rp") + this.format(Math.abs(value));
        },
        format(value) {
            return new Intl.NumberFormat("id-ID").format(value);
        }
    }'
>
    <div class="space-y-5 lg:col-span-2">
        <x-ui.card :title="$isIncome ? 'Detail pemasukan' : 'Detail pengeluaran'">
            <input type="hidden" name="type" value="{{ $type }}">

            <div class="space-y-5">
                <x-ui.money-input
                    name="amount"
                    label="Nominal"
                    :value="$transaction?->amount"
                    required
                />

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input
                        name="date"
                        type="date"
                        label="Tanggal"
                        :value="$dateValue"
                        :max="now()->toDateString()"
                        required
                    />

                    <x-ui.select
                        name="account_id"
                        label="Akun"
                        :options="$accounts->pluck('name', 'id')->all()"
                        :value="$selectedAccount"
                        :placeholder="null"
                        x-model="accountId"
                        required
                    />
                </div>

                <x-ui.select
                    name="category_id"
                    label="Kategori"
                    :options="$categories->pluck('name', 'id')->all()"
                    :value="$selectedCategory"
                    placeholder="Pilih kategori …"
                    required
                />

                <x-ui.textarea
                    name="note"
                    label="Catatan"
                    :value="$transaction?->note"
                    rows="3"
                    placeholder="Opsional"
                />
            </div>
        </x-ui.card>
    </div>

    <div class="space-y-6">
        <x-ui.card title="Dampak saldo">
            <p class="text-xs font-medium tracking-wide text-neutral-500 uppercase dark:text-primary-300">Saldo akun saat ini</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">
                <span x-text="balanceLabel"></span>
            </p>

            <p class="mt-3 text-sm text-neutral-500 dark:text-primary-300">
                Transaksi ini akan
                <span class="font-medium {{ $isIncome ? 'text-income' : 'text-expense' }}">
                    {{ $isIncome ? 'menambah' : 'mengurangi' }}
                </span>
                saldo akun yang dipilih.
            </p>

            @if ($accounts->isEmpty())
                <div class="mt-4 rounded-md border border-warning-border bg-warning-soft p-3 text-sm text-warning-text">
                    Belum ada akun aktif. <a href="{{ route('accounts.index') }}" class="font-medium underline">Tambahkan akun</a> lebih dulu.
                </div>
            @endif

            @if ($categories->isEmpty())
                <div class="mt-4 rounded-md border border-warning-border bg-warning-soft p-3 text-sm text-warning-text">
                    Belum ada kategori aktif. <a href="{{ route('categories.index', ['type' => $type]) }}" class="font-medium underline">Tambahkan kategori</a> lebih dulu.
                </div>
            @endif
        </x-ui.card>

        <x-ui.card title="Tentang transaksi">
            <p class="text-sm text-neutral-500 dark:text-primary-300">
                Tanggal transaksi tidak boleh melebihi hari ini. Transfer antar akun tidak dihitung sebagai pemasukan atau pengeluaran.
            </p>
        </x-ui.card>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-ui.button :href="route('transactions.index')" variant="secondary">Batal</x-ui.button>
            <x-ui.button type="submit" :disabled="$accounts->isEmpty() || $categories->isEmpty()">
                {{ $transaction ? 'Simpan perubahan' : 'Simpan transaksi' }}
            </x-ui.button>
        </div>
    </div>
</div>
