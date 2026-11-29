@php
    $tabs = [
        ['route' => 'settings.show', 'label' => 'Ringkasan', 'active' => 'settings.show'],
        ['route' => 'profile.edit', 'label' => 'Profil', 'active' => 'profile.*'],
        ['route' => 'accounts.index', 'label' => 'Akun', 'active' => 'accounts.*'],
        ['route' => 'categories.index', 'label' => 'Kategori', 'active' => 'categories.*'],
    ];
@endphp

<nav class="mb-6 flex flex-wrap gap-1 border-b border-neutral-200 dark:border-primary-800" aria-label="Navigasi pengaturan">
    @foreach ($tabs as $tab)
        @php $isActive = request()->routeIs($tab['active']); @endphp

        <a
            href="{{ route($tab['route']) }}"
            @class([
                'border-b-2 px-3 py-2 text-sm font-medium transition-colors',
                'border-primary-700 text-primary-700 dark:border-primary-300 dark:text-primary-300' => $isActive,
                'border-transparent text-neutral-500 hover:text-neutral-900 dark:text-primary-300 dark:hover:text-white' => ! $isActive,
            ])
            @if ($isActive) aria-current="page" @endif
        >
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
