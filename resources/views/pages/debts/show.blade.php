@php
    $isReceivable = $debt->isReceivable();
    $remaining = $debt->remainingAmount();
@endphp

<x-app-layout>
    <x-slot name="header">{{ $debt->typeLabel() }} · {{ $debt->counterparty }}</x-slot>

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('debts.index', ['type' => $debt->type]) }}" class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">
            ← Kembali ke daftar {{ $isReceivable ? 'piutang' : 'hutang' }}
        </a>

        @if ($remaining > 0)
            <x-ui.button type="button" x-on:click="$dispatch('open-modal', 'debt-payment')">
                <x-ui.icon name="plus" class="h-4 w-4" />
                {{ $isReceivable ? 'Terima pembayaran' : 'Catat pembayaran' }}
            </x-ui.button>
        @endif
    </div>

    <div class="mb-6 flex flex-wrap items-center gap-2">
        <x-ui.badge :variant="$isReceivable ? 'info' : 'neutral'">{{ $debt->typeLabel() }}</x-ui.badge>
        <x-ui.badge :variant="match ($debt->status) {
            \App\Models\Debt::STATUS_PAID => 'success',
            \App\Models\Debt::STATUS_PARTIAL => 'warning',
            default => 'neutral',
        }">{{ $debt->statusLabel() }}</x-ui.badge>

        @if ($debt->isOverdue())
            <x-ui.badge variant="danger">Terlambat</x-ui.badge>
        @endif

        @if ($debt->principal_transaction_id)
            <x-ui.badge variant="neutral">Pokok tercatat di saldo</x-ui.badge>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Pokok" :value="\App\Support\Money::format($debt->principal)" icon="banknotes" />
        <x-ui.stat label="Sudah dibayar" :value="\App\Support\Money::format($debt->paidAmount())" icon="arrow-down" />
        <x-ui.stat :label="$isReceivable ? 'Sisa piutang' : 'Sisa hutang'" :value="\App\Support\Money::format($remaining)" icon="wallet" />
        <x-ui.stat label="Jatuh tempo" :value="$debt->due_date ? $debt->due_date->locale('id')->translatedFormat('d M Y') : '—'" icon="calendar" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Informasi" class="lg:col-span-1">
            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-xs font-medium text-neutral-500 uppercase dark:text-primary-300">{{ $isReceivable ? 'Peminjam' : 'Kreditur' }}</dt>
                    <dd class="mt-0.5 font-medium text-neutral-900 dark:text-neutral-100">{{ $debt->counterparty }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-neutral-500 uppercase dark:text-primary-300">{{ $isReceivable ? 'Tanggal dipinjamkan' : 'Tanggal pinjam' }}</dt>
                    <dd class="mt-0.5 text-neutral-900 dark:text-neutral-100">{{ $debt->start_date->locale('id')->translatedFormat('d F Y') }}</dd>
                </div>
                @if ($isReceivable)
                    <div>
                        <dt class="text-xs font-medium text-neutral-500 uppercase dark:text-primary-300">Umur piutang</dt>
                        <dd class="mt-0.5 text-neutral-900 dark:text-neutral-100">{{ $debt->ageInDays() }} hari</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-xs font-medium text-neutral-500 uppercase dark:text-primary-300">Akun terkait</dt>
                    <dd class="mt-0.5 text-neutral-900 dark:text-neutral-100">{{ $debt->account?->name ?? 'Tidak terkait akun' }}</dd>
                </div>
                @if ($debt->note)
                    <div>
                        <dt class="text-xs font-medium text-neutral-500 uppercase dark:text-primary-300">Catatan</dt>
                        <dd class="mt-0.5 text-neutral-900 dark:text-neutral-100">{{ $debt->note }}</dd>
                    </div>
                @endif
            </dl>
        </x-ui.card>

        <x-ui.card title="Riwayat pembayaran" class="lg:col-span-2" :padded="false">
            @if ($payments->isEmpty())
                <x-ui.empty-state title="Belum ada pembayaran" description="Pembayaran sebagian atau pelunasan akan tampil di sini." icon="banknotes" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-neutral-50 text-xs tracking-wide text-neutral-500 uppercase dark:bg-primary-800 dark:text-primary-300">
                            <tr>
                                <th scope="col" class="px-5 py-3 text-left font-medium">Tanggal</th>
                                <th scope="col" class="px-5 py-3 text-left font-medium">Akun</th>
                                <th scope="col" class="px-5 py-3 text-left font-medium">Catatan</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">Nominal</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 dark:divide-primary-800">
                            @foreach ($payments as $payment)
                                <tr class="hover:bg-neutral-50 dark:hover:bg-primary-800/50">
                                    <td class="px-5 py-3 whitespace-nowrap text-neutral-600 dark:text-primary-300">{{ $payment->date->locale('id')->translatedFormat('d M Y') }}</td>
                                    <td class="px-5 py-3 text-neutral-600 dark:text-primary-300">{{ $payment->account?->name }}</td>
                                    <td class="px-5 py-3 text-neutral-600 dark:text-primary-300">{{ $payment->note ?: '—' }}</td>
                                    <td class="px-5 py-3 text-right font-medium tabular-nums text-neutral-900 dark:text-neutral-100">{{ \App\Support\Money::format($payment->amount) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <x-ui.button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            x-on:click="$dispatch('open-modal', 'payment-delete-{{ $payment->id }}')"
                                        >
                                            Hapus
                                        </x-ui.button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>

    <x-ui.modal name="debt-payment" :title="$isReceivable ? 'Terima pembayaran' : 'Catat pembayaran'" :open="$errors->any() && old('_form') === 'debt-payment'">
        <form id="debt-payment-form" method="POST" action="{{ route('debts.payments.store', $debt) }}" class="space-y-5">
            @csrf
            <input type="hidden" name="_form" value="debt-payment">

            <x-ui.money-input name="amount" label="Nominal pembayaran" :value="old('amount')" hint="Maksimal {{ \App\Support\Money::format($remaining) }}." required />
            <x-ui.input name="date" type="date" label="Tanggal pembayaran" :value="old('date', now()->toDateString())" :max="now()->toDateString()" required />

            <x-ui.select
                name="account_id"
                label="Akun"
                :options="$accounts->pluck('name', 'id')->all()"
                :value="old('account_id')"
                placeholder="Pilih akun …"
                required
            />

            <x-ui.textarea name="note" label="Catatan" :value="old('note')" rows="2" placeholder="Opsional" />

            @if ($accounts->isEmpty())
                <div class="rounded-md border border-warning-border bg-warning-soft p-3 text-sm text-warning-text">
                    Tambahkan akun aktif terlebih dahulu untuk mencatat pembayaran.
                </div>
            @endif
        </form>

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'debt-payment')">Batal</x-ui.button>
            <x-ui.button type="submit" form="debt-payment-form" :disabled="$accounts->isEmpty()">Simpan pembayaran</x-ui.button>
        </x-slot>
    </x-ui.modal>

    @foreach ($payments as $payment)
        <x-ui.modal :name="'payment-delete-'.$payment->id" title="Hapus pembayaran">
            <p class="text-sm text-neutral-600 dark:text-primary-300">
                Hapus pembayaran sebesar <strong class="text-neutral-900 dark:text-neutral-100">{{ \App\Support\Money::format($payment->amount) }}</strong>?
                Transaksi terkait juga dihapus dan status {{ $debt->typeLabel() }} dihitung ulang.
            </p>

            <x-slot name="footer">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'payment-delete-{{ $payment->id }}')">Batal</x-ui.button>
                <form method="POST" action="{{ route('debts.payments.destroy', [$debt, $payment]) }}">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger">Ya, hapus</x-ui.button>
                </form>
            </x-slot>
        </x-ui.modal>
    @endforeach
</x-app-layout>
