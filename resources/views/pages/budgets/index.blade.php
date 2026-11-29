<x-app-layout>
    <x-slot name="header">Anggaran</x-slot>

    @php
        $categoryOptions = $categories
            ->mapWithKeys(fn ($category) => [$category->id => ($category->parent_id ? '— ' : '').$category->name])
            ->all();
    @endphp

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-2">
            <a href="{{ route('budgets.index', ['period' => $period->previous()->key()]) }}" class="rounded-md border border-neutral-200 px-2.5 py-1.5 text-sm text-neutral-600 hover:bg-neutral-50 dark:border-primary-700 dark:text-primary-300 dark:hover:bg-primary-800" aria-label="Periode sebelumnya">‹</a>

            <form method="GET" action="{{ route('budgets.index') }}" class="flex items-center gap-2">
                <input
                    type="month"
                    name="period"
                    value="{{ $period->key() }}"
                    class="h-9 rounded-md border-neutral-300 bg-white px-3 text-sm text-neutral-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:border-primary-700 dark:bg-primary-950 dark:text-neutral-100"
                    aria-label="Pilih periode anggaran"
                >
                <x-ui.button type="submit" variant="secondary" size="sm">Lihat</x-ui.button>
            </form>

            <a href="{{ route('budgets.index', ['period' => $period->next()->key()]) }}" class="rounded-md border border-neutral-200 px-2.5 py-1.5 text-sm text-neutral-600 hover:bg-neutral-50 dark:border-primary-700 dark:text-primary-300 dark:hover:bg-primary-800" aria-label="Periode berikutnya">›</a>
        </div>

        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('budgets.copy') }}">
                @csrf
                <input type="hidden" name="period" value="{{ $period->key() }}">
                <x-ui.button type="submit" variant="secondary">Salin dari bulan lalu</x-ui.button>
            </form>

            <x-ui.button type="button" x-on:click="$dispatch('open-modal', 'budget-create')">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Tambah anggaran
            </x-ui.button>
        </div>
    </div>

    @if ($overIncome)
        <div class="mb-6 rounded-lg border border-warning-border bg-warning-soft p-4 text-warning-text" role="alert">
            <p class="text-sm font-medium">Total anggaran melebihi pemasukan bulan ini.</p>
            <p class="mt-0.5 text-sm">
                Total anggaran {{ \App\Support\Money::format($totalBudget) }}, pemasukan {{ \App\Support\Money::format($income) }}.
                Anggaran tetap bisa disimpan.
            </p>
        </div>
    @endif

    <x-ui.card :padded="false">
        @if ($summaries->isEmpty())
            <x-ui.empty-state
                title="Belum ada anggaran"
                description="Tetapkan anggaran per kategori untuk memantau pengeluaran bulan ini."
                icon="chart-pie"
            >
                <x-slot name="action">
                    <div class="flex flex-wrap justify-center gap-2">
                        <x-ui.button type="button" x-on:click="$dispatch('open-modal', 'budget-create')">Atur manual</x-ui.button>
                        <form method="POST" action="{{ route('budgets.copy') }}">
                            @csrf
                            <input type="hidden" name="period" value="{{ $period->key() }}">
                            <x-ui.button type="submit" variant="secondary">Salin dari bulan lalu</x-ui.button>
                        </form>
                    </div>
                </x-slot>
            </x-ui.empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-neutral-50 text-xs tracking-wide text-neutral-500 uppercase dark:bg-primary-800 dark:text-primary-300">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Kategori</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Anggaran</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Terpakai</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Sisa</th>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Progres</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-primary-800">
                        @foreach ($summaries as $summary)
                            @php $percentage = (int) round($summary->percentage); @endphp
                            <tr class="hover:bg-neutral-50 dark:hover:bg-primary-800/50">
                                <td class="px-5 py-4">
                                    <p class="font-medium text-neutral-900 dark:text-neutral-100">{{ $summary->category?->name ?? 'Kategori' }}</p>
                                    @if ($percentage >= 100)
                                        <x-ui.badge variant="danger" class="mt-1">Terlampaui</x-ui.badge>
                                    @elseif ($percentage >= 80)
                                        <x-ui.badge variant="warning" class="mt-1">Hampir habis</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="success" class="mt-1">Aman</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right tabular-nums text-neutral-900 dark:text-neutral-100">{{ \App\Support\Money::format($summary->budget->amount) }}</td>
                                <td class="px-5 py-4 text-right tabular-nums text-neutral-900 dark:text-neutral-100">{{ \App\Support\Money::format($summary->used) }}</td>
                                <td class="px-5 py-4 text-right font-medium tabular-nums {{ $summary->remaining < 0 ? 'text-expense' : 'text-income' }}">
                                    {{ \App\Support\Money::format($summary->remaining) }}
                                </td>
                                <td class="px-5 py-4">
                                    <x-ui.progress :value="$summary->percentage" :label="$percentage.'% terpakai'" />
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <x-ui.button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        x-on:click="$dispatch('open-modal', 'budget-edit-{{ $summary->budget->id }}')"
                                    >
                                        Ubah
                                    </x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-neutral-200 dark:border-primary-800">
                        <tr>
                            <td class="px-5 py-3 text-sm font-medium text-neutral-600 dark:text-primary-300">Total</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">{{ \App\Support\Money::format($totalBudget) }}</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">{{ \App\Support\Money::format($summaries->sum('used')) }}</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums {{ $totalBudget - $summaries->sum('used') < 0 ? 'text-expense' : 'text-income' }}">
                                {{ \App\Support\Money::format($totalBudget - $summaries->sum('used')) }}
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.modal
        name="budget-create"
        title="Tambah anggaran"
        :open="$errors->any() && old('_form') === 'budget-create'"
    >
        <form id="budget-create-form" method="POST" action="{{ route('budgets.store') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="_form" value="budget-create">
            <input type="hidden" name="period" value="{{ $period->key() }}">

            <x-ui.select
                name="category_id"
                label="Kategori pengeluaran"
                :options="$categoryOptions"
                :value="old('category_id')"
                placeholder="Pilih kategori …"
                required
            />

            <x-ui.money-input name="amount" label="Nominal anggaran" :value="old('amount')" required />
        </form>

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'budget-create')">Batal</x-ui.button>
            <x-ui.button type="submit" form="budget-create-form">Simpan anggaran</x-ui.button>
        </x-slot>
    </x-ui.modal>

    @foreach ($summaries as $summary)
        <x-ui.modal
            :name="'budget-edit-'.$summary->budget->id"
            title="Ubah anggaran"
            :open="$errors->any() && old('_form') === 'budget-edit-'.$summary->budget->id"
        >
            <form id="budget-edit-{{ $summary->budget->id }}" method="POST" action="{{ route('budgets.update', $summary->budget) }}" class="space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="budget-edit-{{ $summary->budget->id }}">
                <input type="hidden" name="category_id" value="{{ $summary->budget->category_id }}">
                <input type="hidden" name="period" value="{{ $summary->budget->period }}">

                <div>
                    <span class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">Kategori</span>
                    <p class="mt-1 text-sm text-neutral-900 dark:text-neutral-100">{{ $summary->category?->name }}</p>
                </div>

                <x-ui.money-input
                    name="amount"
                    label="Nominal anggaran"
                    :value="old('amount', $summary->budget->amount)"
                    required
                />
            </form>

            <x-slot name="footer">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'budget-edit-{{ $summary->budget->id }}')">Batal</x-ui.button>
                <x-ui.button type="submit" form="budget-edit-{{ $summary->budget->id }}">Simpan perubahan</x-ui.button>
            </x-slot>
        </x-ui.modal>
    @endforeach
</x-app-layout>
