@php
    $isReceivable = $type === \App\Models\Debt::TYPE_RECEIVABLE;
    $counterpartyLabel = $isReceivable ? 'Nama peminjam' : 'Nama kreditur';
@endphp

<x-app-layout>
    <x-slot name="header">{{ $isReceivable ? 'Tambah Piutang' : 'Tambah Hutang' }}</x-slot>

    <form method="POST" action="{{ route('debts.store') }}" x-data="{ record: {{ old('record_to_balance') ? 'true' : 'false' }} }">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-2">
                <x-ui.card :title="$isReceivable ? 'Detail piutang' : 'Detail hutang'">
                    <div class="space-y-5">
                        <x-ui.input
                            name="counterparty"
                            :label="$counterpartyLabel"
                            :value="old('counterparty')"
                            placeholder="{{ $isReceivable ? 'Contoh: Budi' : 'Contoh: Bank BCA' }}"
                            required
                        />

                        <x-ui.money-input name="principal" :label="$isReceivable ? 'Nominal yang dipinjamkan' : 'Nominal pokok'" :value="old('principal')" required />

                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-ui.input
                                name="start_date"
                                type="date"
                                :label="$isReceivable ? 'Tanggal dipinjamkan' : 'Tanggal pinjam'"
                                :value="old('start_date', now()->toDateString())"
                                :max="now()->toDateString()"
                                required
                            />

                            <x-ui.input
                                name="due_date"
                                type="date"
                                label="Jatuh tempo"
                                :value="old('due_date')"
                                hint="Opsional."
                            />
                        </div>

                        <x-ui.select
                            name="account_id"
                            :label="$isReceivable ? 'Akun sumber dana' : 'Akun penerima dana'"
                            :options="$accounts->pluck('name', 'id')->all()"
                            :value="old('account_id')"
                            placeholder="Tidak dicatat ke saldo"
                            x-bind:required="record"
                        />

                        <label for="record_to_balance" class="flex items-start gap-3 rounded-md border border-neutral-200 p-3 dark:border-primary-800">
                            <input
                                id="record_to_balance"
                                type="checkbox"
                                name="record_to_balance"
                                value="1"
                                x-model="record"
                                @checked(old('record_to_balance'))
                                class="mt-0.5 rounded border-neutral-300 text-primary-700 focus:ring-primary-500 dark:border-primary-700 dark:bg-primary-950"
                            >
                            <span class="text-sm text-neutral-700 dark:text-neutral-300">
                                Catat ke saldo akun
                                <span class="mt-0.5 block text-xs text-neutral-500 dark:text-primary-300">
                                    {{ $isReceivable
                                        ? 'Membuat transaksi pengeluaran sebesar pokok piutang.'
                                        : 'Membuat transaksi pemasukan sebesar pokok hutang.' }}
                                </span>
                            </span>
                        </label>

                        <x-ui.textarea name="note" label="Catatan" :value="old('note')" rows="3" placeholder="Opsional" />
                    </div>
                </x-ui.card>
            </div>

            <div class="space-y-6">
                <x-ui.card title="Cara kerja">
                    <p class="text-sm text-neutral-500 dark:text-primary-300">
                        {{ $isReceivable
                            ? 'Piutang adalah uang Anda yang dipinjam orang lain. Pembayaran yang diterima akan tercatat sebagai pemasukan.'
                            : 'Hutang adalah kewajiban yang harus Anda bayar. Pembayaran akan tercatat sebagai pengeluaran.' }}
                    </p>

                    <p class="mt-3 text-sm text-neutral-500 dark:text-primary-300">
                        Status berubah otomatis: belum lunas → sebagian → lunas berdasarkan total pembayaran.
                    </p>

                    @if ($accounts->isEmpty())
                        <div class="mt-4 rounded-md border border-warning-border bg-warning-soft p-3 text-sm text-warning-text">
                            Belum ada akun aktif. Anda tetap bisa mencatat kewajiban tanpa memengaruhi saldo.
                        </div>
                    @endif
                </x-ui.card>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <x-ui.button :href="route('debts.index', ['type' => $type])" variant="secondary">Batal</x-ui.button>
                    <x-ui.button type="submit">Simpan {{ $isReceivable ? 'piutang' : 'hutang' }}</x-ui.button>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
