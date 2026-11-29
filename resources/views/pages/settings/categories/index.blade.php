<x-app-layout>
    <x-slot name="header">Kategori</x-slot>

    @include('pages.settings._nav')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="inline-flex rounded-md border border-neutral-200 bg-white p-1 dark:border-primary-700 dark:bg-primary-900" role="tablist" aria-label="Tipe kategori">
            @foreach ($types as $typeValue => $typeLabel)
                <a
                    href="{{ route('categories.index', ['type' => $typeValue]) }}"
                    @class([
                        'rounded px-3 py-1.5 text-sm font-medium transition-colors',
                        'bg-primary-700 text-white' => $type === $typeValue,
                        'text-neutral-600 hover:bg-neutral-100 dark:text-primary-300 dark:hover:bg-primary-800' => $type !== $typeValue,
                    ])
                    role="tab"
                    @if ($type === $typeValue) aria-selected="true" @endif
                >
                    {{ $typeLabel }}
                </a>
            @endforeach
        </div>

        <x-ui.button type="button" x-on:click="$dispatch('open-modal', 'category-create')">
            <x-ui.icon name="plus" class="h-4 w-4" />
            Tambah kategori
        </x-ui.button>
    </div>

    <x-ui.card :padded="false">
        @if ($categories->isEmpty())
            <x-ui.empty-state
                title="Belum ada kategori"
                description="Tambahkan kategori agar transaksi bisa dikelompokkan."
                icon="chart-pie"
            >
                <x-slot name="action">
                    <x-ui.button type="button" x-on:click="$dispatch('open-modal', 'category-create')">
                        Tambah kategori
                    </x-ui.button>
                </x-slot>
            </x-ui.empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-neutral-50 text-xs tracking-wide text-neutral-500 uppercase dark:bg-primary-800 dark:text-primary-300">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Kategori</th>
                            <th scope="col" class="px-5 py-3 text-left font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-primary-800">
                        @foreach ($categories as $category)
                            <tr class="h-12 hover:bg-neutral-50 dark:hover:bg-primary-800/50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-black/10 text-white"
                                            style="background-color: {{ $category->color ?? '#24406B' }}"
                                            aria-hidden="true"
                                        >
                                            <x-ui.icon :name="$category->icon ?? 'banknotes'" class="h-4 w-4" />
                                        </span>
                                        <span class="font-medium text-neutral-900 dark:text-neutral-100">{{ $category->name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :variant="$category->is_active ? 'success' : 'neutral'">
                                        {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-ui.button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            x-on:click="$dispatch('open-modal', 'category-create-child-{{ $category->id }}')"
                                        >
                                            Subkategori
                                        </x-ui.button>

                                        <x-ui.button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            x-on:click="$dispatch('open-modal', 'category-edit-{{ $category->id }}')"
                                        >
                                            Ubah
                                        </x-ui.button>

                                        <form method="POST" action="{{ route('categories.status', $category) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-ui.button type="submit" variant="ghost" size="sm">
                                                {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </x-ui.button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            @foreach ($category->children as $child)
                                <tr class="h-12 bg-neutral-50/50 hover:bg-neutral-50 dark:bg-primary-950/30 dark:hover:bg-primary-800/50">
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3 pl-8">
                                            <span class="h-4 w-px bg-neutral-300 dark:bg-primary-700" aria-hidden="true"></span>
                                            <span class="text-neutral-600 dark:text-primary-300">{{ $child->name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3">
                                        <x-ui.badge :variant="$child->is_active ? 'success' : 'neutral'">
                                            {{ $child->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="px-5 py-3">
                                        <div class="flex items-center justify-end gap-1">
                                            <x-ui.button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                x-on:click="$dispatch('open-modal', 'category-edit-{{ $child->id }}')"
                                            >
                                                Ubah
                                            </x-ui.button>

                                            <form method="POST" action="{{ route('categories.status', $child) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button type="submit" variant="ghost" size="sm">
                                                    {{ $child->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </x-ui.button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.modal
        name="category-create"
        title="Tambah kategori"
        :open="$errors->any() && old('_form') === 'category-create'"
    >
        <form id="category-create-form" method="POST" action="{{ route('categories.store') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="_form" value="category-create">

            @include('pages.settings.categories._form', [
                'category' => null,
                'parentId' => null,
            ])
        </form>

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'category-create')">
                Batal
            </x-ui.button>
            <x-ui.button type="submit" form="category-create-form">Simpan kategori</x-ui.button>
        </x-slot>
    </x-ui.modal>

    @foreach ($categories as $category)
        <x-ui.modal
            :name="'category-create-child-'.$category->id"
            title="Tambah subkategori"
            :open="$errors->any() && old('_form') === 'category-create-child-'.$category->id"
        >
            <form id="category-create-child-{{ $category->id }}" method="POST" action="{{ route('categories.store') }}" class="space-y-5">
                @csrf
                <input type="hidden" name="_form" value="category-create-child-{{ $category->id }}">

                @include('pages.settings.categories._form', [
                    'category' => null,
                    'parentId' => $category->id,
                ])
            </form>

            <x-slot name="footer">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'category-create-child-{{ $category->id }}')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" form="category-create-child-{{ $category->id }}">Simpan subkategori</x-ui.button>
            </x-slot>
        </x-ui.modal>
    @endforeach

    @foreach ($categories as $category)
        @foreach ($category->children->concat([$category]) as $editable)
            <x-ui.modal
                :name="'category-edit-'.$editable->id"
                title="Ubah kategori"
                :open="$errors->any() && old('_form') === 'category-edit-'.$editable->id"
            >
                <form id="category-edit-{{ $editable->id }}" method="POST" action="{{ route('categories.update', $editable) }}" class="space-y-5">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="category-edit-{{ $editable->id }}">

                    @include('pages.settings.categories._form', [
                        'category' => $editable,
                        'parentId' => null,
                    ])
                </form>

                <x-slot name="footer">
                    <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'category-edit-{{ $editable->id }}')">
                        Batal
                    </x-ui.button>
                    <x-ui.button type="submit" form="category-edit-{{ $editable->id }}">Simpan perubahan</x-ui.button>
                </x-slot>
            </x-ui.modal>
        @endforeach
    @endforeach
</x-app-layout>
