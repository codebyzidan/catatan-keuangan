<x-app-layout>
    <x-slot name="header">Akun & Dompet</x-slot>

    @include('pages.settings._nav')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-neutral-500 dark:text-primary-300">
            Kelola sumber dana: tunai, rekening bank, e-wallet, dan kartu kredit.
        </p>

        <x-ui.button type="button" x-on:click="$dispatch('open-modal', 'account-create')">
            <x-ui.icon name="plus" class="h-4 w-4" />
            Tambah akun
        </x-ui.button>
    </div>

    <x-ui.card :padded="false">
        @if ($accounts->isEmpty())
            <x-ui.empty-state
                title="Belum ada akun"
                description="Tambahkan akun pertama agar transaksi bisa dicatat."
                icon="wallet"
            >
                <x-slot name="action">
                    <x-ui.button type="button" x-on:click="$dispatch('open-modal', 'account-create')">
                        Tambah akun
                    </x-ui.button>
                </x-slot>
            </x-ui.empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-neutral-50 text-xs tracking-wide text-neutral-500 uppercase dark:bg-primary-800 dark:text-primary-300">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Akun</th>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Tipe</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Saldo</th>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-primary-800">
                        @foreach ($accounts as $account)
                            <tr class="h-12 hover:bg-neutral-50 dark:hover:bg-primary-800/50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="h-8 w-8 shrink-0 rounded-md border border-black/10"
                                            style="background-color: {{ $account->color ?? '#24406B' }}"
                                            aria-hidden="true"
                                        ></span>
                                        <span class="font-medium text-neutral-900 dark:text-neutral-100">{{ $account->name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-neutral-600 dark:text-primary-300">{{ $account->typeLabel() }}</td>
                                <td class="px-5 py-3 text-right font-medium tabular-nums text-neutral-900 dark:text-neutral-100">
                                    {{ \App\Support\Money::format($account->current_balance) }}
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :variant="$account->is_active ? 'success' : 'neutral'">
                                        {{ $account->is_active ? 'Aktif' : 'Diarsipkan' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-ui.button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            x-on:click="$dispatch('open-modal', 'account-adjust-{{ $account->id }}')"
                                        >
                                            Sesuaikan saldo
                                        </x-ui.button>

                                        <x-ui.button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            x-on:click="$dispatch('open-modal', 'account-edit-{{ $account->id }}')"
                                        >
                                            Ubah
                                        </x-ui.button>

                                        <form method="POST" action="{{ route('accounts.status', $account) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-ui.button type="submit" variant="ghost" size="sm">
                                                {{ $account->is_active ? 'Arsipkan' : 'Aktifkan' }}
                                            </x-ui.button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.modal
        name="account-create"
        title="Tambah akun"
        :open="$errors->any() && old('_form') === 'account-create'"
    >
        <form id="account-create-form" method="POST" action="{{ route('accounts.store') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="_form" value="account-create">

            @include('pages.settings.accounts._form', ['account' => null])
        </form>

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'account-create')">
                Batal
            </x-ui.button>
            <x-ui.button type="submit" form="account-create-form">Simpan akun</x-ui.button>
        </x-slot>
    </x-ui.modal>

    @foreach ($accounts as $account)
        <x-ui.modal
            :name="'account-edit-'.$account->id"
            title="Ubah akun"
            :open="$errors->any() && old('_form') === 'account-edit-'.$account->id"
        >
            <form id="account-edit-{{ $account->id }}" method="POST" action="{{ route('accounts.update', $account) }}" class="space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="account-edit-{{ $account->id }}">

                @include('pages.settings.accounts._form', ['account' => $account])
            </form>

            <x-slot name="footer">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'account-edit-{{ $account->id }}')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" form="account-edit-{{ $account->id }}">Simpan perubahan</x-ui.button>
            </x-slot>
        </x-ui.modal>

        <x-ui.modal
            :name="'account-adjust-'.$account->id"
            title="Sesuaikan saldo"
            :open="$errors->any() && old('_form') === 'account-adjust-'.$account->id"
        >
            <form id="account-adjust-{{ $account->id }}" method="POST" action="{{ route('accounts.adjust', $account) }}" class="space-y-5">
                @csrf
                <input type="hidden" name="_form" value="account-adjust-{{ $account->id }}">

                <div
                    class="space-y-5"
                    x-data="{
                        current: {{ $account->current_balance }},
                        actual: '{{ old('actual_balance', $account->current_balance) }}',
                        get difference() {
                            const parsed = Number(String(this.actual).replace(/[^\d-]/g, '') || 0);
                            return parsed - this.current;
                        },
                        get differenceLabel() {
                            const value = this.difference;
                            return (value < 0 ? '-Rp' : 'Rp') + new Intl.NumberFormat('id-ID').format(Math.abs(value));
                        }
                    }"
                >
                    <div class="rounded-md border border-neutral-200 bg-neutral-50 p-3 text-sm dark:border-primary-800 dark:bg-primary-950">
                        <p class="text-neutral-500 dark:text-primary-300">Saldo sistem saat ini</p>
                        <p class="mt-1 text-lg font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">
                            {{ \App\Support\Money::format($account->current_balance) }}
                        </p>
                    </div>

                    <x-ui.input
                        name="actual_balance"
                        label="Saldo nyata menurut Anda"
                        :value="old('actual_balance', $account->current_balance)"
                        inputmode="numeric"
                        hint="Masukkan saldo yang benar-benar ada. Selisih akan dicatat sebagai transaksi penyesuaian."
                        x-model="actual"
                        required
                    />

                    <p class="text-sm text-neutral-500 dark:text-primary-300">
                        Selisih:
                        <span class="font-medium tabular-nums text-neutral-900 dark:text-neutral-100" x-text="differenceLabel"></span>
                    </p>

                    <x-ui.input
                        name="date"
                        type="date"
                        label="Tanggal penyesuaian"
                        :value="old('date', now()->toDateString())"
                        :max="now()->toDateString()"
                        required
                    />

                    <x-ui.textarea name="note" label="Catatan" :value="old('note')" rows="2" placeholder="Opsional" />
                </div>
            </form>

            <x-slot name="footer">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'account-adjust-{{ $account->id }}')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" form="account-adjust-{{ $account->id }}">Simpan penyesuaian</x-ui.button>
            </x-slot>
        </x-ui.modal>
    @endforeach
</x-app-layout>
