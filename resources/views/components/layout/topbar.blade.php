@props(['notificationCount' => 0])

<header class="sticky top-0 z-30 flex h-16 items-center gap-2 border-b border-neutral-200 bg-white/95 px-4 backdrop-blur sm:px-5 lg:px-8 dark:border-primary-800 dark:bg-primary-900/95">
    <button
        type="button"
        x-on:click="sidebarOpen = true"
        :aria-expanded="sidebarOpen"
        aria-controls="app-sidebar"
        class="inline-flex h-10 w-10 items-center justify-center rounded-md text-neutral-600 transition-colors hover:bg-neutral-100 focus-visible:ring-2 focus-visible:ring-primary-500 lg:hidden dark:text-neutral-300 dark:hover:bg-primary-800"
        aria-label="Buka menu navigasi"
    >
        <x-ui.icon name="menu" class="h-5 w-5" />
    </button>

    <button
        type="button"
        x-on:click="toggleSidebar()"
        :aria-expanded="! collapsed"
        aria-controls="app-sidebar"
        class="hidden h-10 w-10 items-center justify-center rounded-md text-neutral-600 transition-colors hover:bg-neutral-100 focus-visible:ring-2 focus-visible:ring-primary-500 lg:inline-flex dark:text-neutral-300 dark:hover:bg-primary-800"
        aria-label="Perkecil atau perbesar sidebar"
    >
        <x-ui.icon name="menu" class="h-5 w-5" />
    </button>

    <div class="min-w-0 flex-1">
        <div class="truncate text-base font-semibold text-neutral-900 dark:text-neutral-100">
            {{ $slot }}
        </div>
    </div>

    <div class="flex shrink-0 items-center gap-1">
        @if (Route::has('transactions.create'))
            <x-ui.button :href="route('transactions.create')" size="sm" class="hidden sm:inline-flex">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Tambah
            </x-ui.button>
        @endif

        @if (Route::has('notifications.index'))
            <a
                href="{{ route('notifications.index') }}"
                class="relative inline-flex h-10 w-10 items-center justify-center rounded-md text-neutral-600 transition-colors hover:bg-neutral-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-neutral-300 dark:hover:bg-primary-800"
                aria-label="Notifikasi"
            >
                <x-ui.icon name="bell" class="h-5 w-5" />
                @if ($notificationCount > 0)
                    <span class="absolute top-1.5 right-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-expense px-1 text-[10px] font-semibold text-white">{{ $notificationCount }}</span>
                @endif
            </a>
        @else
            <span
                class="inline-flex h-10 w-10 cursor-default items-center justify-center rounded-md text-neutral-400 dark:text-primary-300"
                aria-label="Notifikasi belum tersedia"
                title="Notifikasi belum tersedia"
            >
                <x-ui.icon name="bell" class="h-5 w-5" />
            </span>
        @endif

        <button
            type="button"
            x-data
            x-on:click="const dark = document.documentElement.classList.toggle('dark'); localStorage.setItem('theme', dark ? 'dark' : 'light');"
            class="inline-flex h-10 w-10 items-center justify-center rounded-md text-neutral-600 transition-colors hover:bg-neutral-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-neutral-300 dark:hover:bg-primary-800"
            aria-label="Ubah tema terang atau gelap"
            title="Ubah tema"
        >
            <x-ui.icon name="moon" class="h-5 w-5 dark:hidden" />
            <x-ui.icon name="sun" class="hidden h-5 w-5 dark:block" />
        </button>

        <div x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false" class="relative">
            <button
                type="button"
                x-on:click="open = ! open"
                :aria-expanded="open"
                aria-haspopup="menu"
                class="flex items-center gap-2 rounded-full p-1 transition-colors hover:bg-neutral-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-primary-800"
                aria-label="Menu akun"
            >
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-700 dark:bg-primary-800 dark:text-primary-200">
                    {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                </span>
                <span class="hidden max-w-32 truncate text-sm font-medium text-neutral-700 sm:block dark:text-neutral-200">
                    {{ auth()->user()->name }}
                </span>
                <x-ui.icon name="chevron-down" class="hidden h-4 w-4 text-neutral-500 sm:block dark:text-primary-300" />
            </button>

            <div
                x-show="open"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 -translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="absolute right-0 z-50 mt-2 w-60 rounded-lg border border-neutral-200 bg-white p-1 shadow-[0_4px_12px_rgba(15,23,42,0.08)] dark:border-primary-800 dark:bg-primary-900"
                role="menu"
            >
                <div class="border-b border-neutral-200 px-3 py-2.5 dark:border-primary-800">
                    <p class="truncate text-sm font-medium text-neutral-900 dark:text-neutral-100">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-neutral-500 dark:text-primary-300">{{ auth()->user()->email }}</p>
                </div>

                <a href="{{ route('profile.edit') }}" class="mt-1 flex items-center gap-2 rounded-md px-3 py-2 text-sm text-neutral-700 transition-colors hover:bg-neutral-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-neutral-200 dark:hover:bg-primary-800" role="menuitem">
                    <x-ui.icon name="user" class="h-4 w-4" />
                    Profil
                </a>

                <a href="{{ route('settings.show') }}" class="flex items-center gap-2 rounded-md px-3 py-2 text-sm text-neutral-700 transition-colors hover:bg-neutral-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-neutral-200 dark:hover:bg-primary-800" role="menuitem">
                    <x-ui.icon name="cog" class="h-4 w-4" />
                    Pengaturan
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-sm text-expense transition-colors hover:bg-expense-soft focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-red-400 dark:hover:bg-red-950" role="menuitem">
                        <x-ui.icon name="arrow-uturn-left" class="h-4 w-4" />
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
