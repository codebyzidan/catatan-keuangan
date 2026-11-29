<x-app-layout>
    <x-slot name="header">Tagihan Berulang</x-slot>

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-neutral-500 dark:text-primary-300">
            Tagihan berulang membuat transaksi otomatis sesuai jadwal atau hanya menjadi pengingat.
        </p>

        <x-ui.button :href="route('bills.create')">
            <x-ui.icon name="plus" class="h-4 w-4" />
            Tambah tagihan
        </x-ui.button>
    </div>

    <x-ui.card :padded="false">
        @if ($bills->isEmpty())
            <x-ui.empty-state
                title="Belum ada tagihan berulang"
                description="Daftarkan langganan, listrik, atau internet agar tidak terlewat."
                icon="clock"
            >
                <x-slot name="action">
                    <x-ui.button :href="route('bills.create')">Tambah tagihan</x-ui.button>
                </x-slot>
            </x-ui.empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-neutral-50 text-xs tracking-wide text-neutral-500 uppercase dark:bg-primary-800 dark:text-primary-300">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Tagihan</th>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Jadwal</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Nominal</th>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Berikutnya</th>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-primary-800">
                        @foreach ($bills as $bill)
                            @php
                                $isLate = $bill->status === \App\Models\RecurringBill::STATUS_ACTIVE
                                    && $bill->next_run_date?->lt(today());
                                $isToday = $bill->status === \App\Models\RecurringBill::STATUS_ACTIVE
                                    && $bill->next_run_date?->isToday();
                            @endphp

                            <tr class="hover:bg-neutral-50 dark:hover:bg-primary-800/50">
                                <td class="px-5 py-4">
                                    <p class="font-medium text-neutral-900 dark:text-neutral-100">{{ $bill->name }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500 dark:text-primary-300">
                                        {{ $bill->category?->name }} · {{ $bill->account?->name }}
                                    </p>
                                    @if ($bill->isReminderOnly())
                                        <x-ui.badge variant="info" class="mt-1">Hanya pengingat</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-neutral-600 dark:text-primary-300">{{ $bill->frequencyLabel() }}</td>
                                <td class="px-5 py-4 text-right tabular-nums text-neutral-900 dark:text-neutral-100">
                                    @if ($bill->amount > 0)
                                        {{ \App\Support\Money::format($bill->amount) }}
                                    @else
                                        <span class="text-xs text-neutral-500 dark:text-primary-300">Diisi saat jatuh tempo</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <x-ui.badge :variant="$isLate ? 'danger' : ($isToday ? 'warning' : 'neutral')">
                                        {{ $bill->scheduleLabel() }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-4">
                                    <x-ui.badge :variant="$bill->status === \App\Models\RecurringBill::STATUS_ACTIVE ? 'success' : 'neutral'">
                                        {{ $bill->statusLabel() }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center justify-end gap-1">
                                        @if ($bill->isReminderOnly() && $bill->status !== \App\Models\RecurringBill::STATUS_STOPPED)
                                            <x-ui.button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                x-on:click="$dispatch('open-modal', 'bill-record-{{ $bill->id }}')"
                                            >
                                                Catat
                                            </x-ui.button>
                                        @endif

                                        <x-ui.button :href="route('bills.edit', $bill)" variant="ghost" size="sm">Ubah</x-ui.button>

                                        @if ($bill->status === \App\Models\RecurringBill::STATUS_ACTIVE)
                                            <form method="POST" action="{{ route('bills.status', $bill) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="paused">
                                                <x-ui.button type="submit" variant="ghost" size="sm">Jeda</x-ui.button>
                                            </form>
                                        @elseif ($bill->status === \App\Models\RecurringBill::STATUS_PAUSED)
                                            <form method="POST" action="{{ route('bills.status', $bill) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="active">
                                                <x-ui.button type="submit" variant="ghost" size="sm">Lanjutkan</x-ui.button>
                                            </form>
                                        @endif

                                        @if ($bill->status !== \App\Models\RecurringBill::STATUS_STOPPED)
                                            <form method="POST" action="{{ route('bills.status', $bill) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="stopped">
                                                <x-ui.button type="submit" variant="ghost" size="sm">Hentikan</x-ui.button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    @foreach ($bills as $bill)
        @if ($bill->isReminderOnly() && $bill->status !== \App\Models\RecurringBill::STATUS_STOPPED)
            @php
                $recordDate = $bill->next_run_date && $bill->next_run_date->lte(today())
                    ? $bill->next_run_date->toDateString()
                    : today()->toDateString();
            @endphp

            <x-ui.modal
                :name="'bill-record-'.$bill->id"
                title="Catat tagihan"
                :open="$errors->any() && old('_form') === 'bill-record-'.$bill->id"
            >
                <form id="bill-record-{{ $bill->id }}" method="POST" action="{{ route('bills.record', $bill) }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="_form" value="bill-record-{{ $bill->id }}">

                    <p class="text-sm text-neutral-500 dark:text-primary-300">{{ $bill->name }} · {{ $bill->category?->name }}</p>

                    <x-ui.money-input name="amount" label="Nominal" :value="old('amount', $bill->amount ?: null)" required />
                    <x-ui.input name="date" type="date" label="Tanggal" :value="old('date', $recordDate)" :max="today()->toDateString()" required />
                    <x-ui.textarea name="note" label="Catatan" :value="old('note', $bill->name)" rows="2" />
                </form>

                <x-slot name="footer">
                    <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'bill-record-{{ $bill->id }}')">Batal</x-ui.button>
                    <x-ui.button type="submit" form="bill-record-{{ $bill->id }}">Simpan transaksi</x-ui.button>
                </x-slot>
            </x-ui.modal>
        @endif
    @endforeach
</x-app-layout>
