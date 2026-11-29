@php
    $frequency = old('frequency', $bill?->frequency ?? 'monthly');
    $autoCreate = $errors->any() ? (bool) old('auto_create') : ($bill?->auto_create ?? true);
    $amountValue = old('amount', $bill?->amount ?: null);
@endphp

<div class="grid gap-6 lg:grid-cols-3" x-data='{ frequency: @js($frequency) }'>
    <div class="space-y-5 lg:col-span-2">
        <x-ui.card title="Detail tagihan">
            <div class="space-y-5">
                <x-ui.input name="name" label="Nama tagihan" :value="old('name', $bill?->name)" placeholder="Contoh: Internet IndiHome" required />

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.money-input
                        name="amount"
                        label="Nominal"
                        :value="$amountValue"
                        hint="Biarkan 0 jika nominal diisi saat jatuh tempo."
                    />

                    <x-ui.select
                        name="frequency"
                        label="Frekuensi"
                        :options="\App\Support\Frequency::options()"
                        :value="$frequency"
                        :placeholder="null"
                        x-model="frequency"
                        required
                    />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input
                        name="start_date"
                        type="date"
                        label="Tanggal mulai"
                        :value="old('start_date', $bill?->start_date?->toDateString() ?? now()->toDateString())"
                        required
                    />

                    <div x-show="frequency === 'monthly'" x-cloak>
                        <x-ui.input
                            name="due_day"
                            type="number"
                            label="Tanggal jatuh tempo"
                            :value="old('due_day', $bill?->due_day)"
                            min="1"
                            max="31"
                            hint="Untuk bulan pendek, sistem memakai hari terakhir bulan."
                            x-bind:required="frequency === 'monthly'"
                        />
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.select
                        name="account_id"
                        label="Akun"
                        :options="$accounts->pluck('name', 'id')->all()"
                        :value="old('account_id', $bill?->account_id)"
                        placeholder="Pilih akun …"
                        required
                    />

                    <x-ui.select
                        name="category_id"
                        label="Kategori"
                        :options="$categories->pluck('name', 'id')->all()"
                        :value="old('category_id', $bill?->category_id)"
                        placeholder="Pilih kategori …"
                        required
                    />
                </div>

                <label for="auto_create" class="flex items-start gap-3 rounded-md border border-neutral-200 p-3 dark:border-primary-800">
                    <input
                        id="auto_create"
                        type="checkbox"
                        name="auto_create"
                        value="1"
                        @checked($autoCreate)
                        class="mt-0.5 rounded border-neutral-300 text-primary-700 focus:ring-primary-500 dark:border-primary-700 dark:bg-primary-950"
                    >
                    <span class="text-sm text-neutral-700 dark:text-neutral-300">
                        Buat transaksi otomatis
                        <span class="mt-0.5 block text-xs text-neutral-500 dark:text-primary-300">
                            Jika dimatikan, tagihan hanya muncul sebagai pengingat dan dicatat manual.
                        </span>
                    </span>
                </label>

                <x-ui.textarea name="note" label="Catatan" :value="old('note', $bill?->note)" rows="2" placeholder="Opsional" />
            </div>
        </x-ui.card>
    </div>

    <div class="space-y-6">
        <x-ui.card title="Jadwal">
            <p class="text-sm text-neutral-500 dark:text-primary-300">
                Sistem menghitung jadwal berikutnya otomatis. Jika scheduler terlewat, semua periode yang terlewat dibuat saat proses berikutnya berjalan (catch-up).
            </p>

            <p class="mt-3 text-sm text-neutral-500 dark:text-primary-300">
                Tagihan yang dijeda tidak membuat transaksi. Saat dilanjutkan, jadwal dihitung ulang dari hari ini tanpa mengejar periode jeda.
            </p>

            @if ($accounts->isEmpty() || $categories->isEmpty())
                <div class="mt-4 rounded-md border border-warning-border bg-warning-soft p-3 text-sm text-warning-text">
                    Butuh minimal satu akun dan kategori pengeluaran aktif.
                </div>
            @endif
        </x-ui.card>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-ui.button :href="route('bills.index')" variant="secondary">Batal</x-ui.button>
            <x-ui.button type="submit" :disabled="$accounts->isEmpty() || $categories->isEmpty()">
                {{ $bill ? 'Simpan perubahan' : 'Simpan tagihan' }}
            </x-ui.button>
        </div>
    </div>
</div>
