@php
    $category = $category ?? null;
    $parentId = $parentId ?? null;
    $isChildCreate = $parentId !== null;
    $color = old('color', $category?->color ?? '#24406B');

    $parentOptions = ['' => 'Kategori utama'];

    foreach ($parents as $parentOption) {
        if ($category && $parentOption->id === $category->id) {
            continue;
        }

        $parentOptions[$parentOption->id] = $parentOption->name;
    }
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <x-ui.input
        name="name"
        label="Nama kategori"
        :value="old('name', $category?->name)"
        placeholder="Contoh: Makan & Minum"
        required
    />

    @if ($isChildCreate)
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="hidden" name="parent_id" value="{{ $parentId }}">

        <div>
            <span class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">Kategori induk</span>
            <p class="mt-2 text-sm text-neutral-900 dark:text-neutral-100">
                {{ $parents->firstWhere('id', $parentId)?->name ?? 'Kategori induk' }}
            </p>
        </div>
    @else
        <x-ui.select
            name="type"
            label="Tipe kategori"
            :options="$types"
            :value="old('type', $category?->type ?? $type)"
            :placeholder="null"
            required
        />

        <x-ui.select
            name="parent_id"
            label="Kategori induk"
            :options="$parentOptions"
            :value="old('parent_id', $category?->parent_id)"
            hint="Biarkan 'Kategori utama' untuk membuat kategori tingkat pertama."
            :placeholder="null"
        />
    @endif

    <x-ui.select
        name="icon"
        label="Ikon"
        :options="$icons"
        :value="old('icon', $category?->icon ?? 'banknotes')"
        :placeholder="null"
    />

    <div>
        <label for="category-color-{{ $category?->id ?? ($parentId ? 'child-'.$parentId : 'new') }}" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
            Warna
        </label>
        <input
            id="category-color-{{ $category?->id ?? ($parentId ? 'child-'.$parentId : 'new') }}"
            type="color"
            name="color"
            value="{{ $color }}"
            class="mt-1 h-10 w-full cursor-pointer rounded-md border border-neutral-300 bg-white p-1 dark:border-primary-700 dark:bg-primary-950"
        >
        @error('color')
            <p class="mt-1.5 text-xs text-expense dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>
</div>
