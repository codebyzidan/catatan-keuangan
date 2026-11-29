@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Saku') }}</title>

        <script>
            (function () {
                const storedTheme = localStorage.getItem('theme');
                const dark = storedTheme ? storedTheme === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.classList.toggle('dark', dark);

                const storedSidebar = localStorage.getItem('sidebar-collapsed');
                const collapsed = storedSidebar !== null
                    ? storedSidebar === 'true'
                    : window.matchMedia('(min-width: 1024px) and (max-width: 1279px)').matches;
                document.documentElement.dataset.sidebarCollapsed = collapsed ? 'true' : 'false';
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-neutral-50 font-sans text-neutral-900 antialiased dark:bg-primary-950 dark:text-neutral-100">
        <div x-data="layoutShell()" class="min-h-screen">
            <a
                href="#main-content"
                class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[60] focus:rounded-md focus:bg-primary-700 focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
            >
                Lewati ke konten utama
            </a>

            <div
                x-show="sidebarOpen"
                x-cloak
                x-on:click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-primary-950/50 lg:hidden"
                aria-hidden="true"
            ></div>

            <x-layout.sidebar />

            <div id="app-content" class="lg:pl-60">
                <x-layout.topbar>
                    @isset($header)
                        {{ $header }}
                    @else
                        {{ $title ?? config('app.name', 'Saku') }}
                    @endisset
                </x-layout.topbar>

                <main id="main-content" class="mx-auto w-full max-w-[1200px] px-5 py-6 lg:px-8 lg:py-8">
                    @if (auth()->user()?->must_change_password)
                        <div class="mb-6 flex flex-col gap-3 rounded-lg border border-warning-border bg-warning-soft p-4 text-warning-text sm:flex-row sm:items-center sm:justify-between" role="alert">
                            <div class="flex items-start gap-3">
                                <x-ui.icon name="exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0" />
                                <div>
                                    <p class="text-sm font-medium">Anda masih menggunakan password awal.</p>
                                    <p class="mt-0.5 text-sm">Ganti password agar akun tetap aman.</p>
                                </div>
                            </div>

                            <x-ui.button :href="route('settings.show').'#keamanan'" variant="secondary" size="sm">
                                Ganti password
                            </x-ui.button>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>

            <div class="pointer-events-none fixed inset-x-4 bottom-4 z-[55] flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:bottom-6 sm:items-end">
                @foreach (['success' => 'success', 'status' => 'success', 'error' => 'error', 'warning' => 'warning', 'info' => 'info'] as $key => $type)
                    @if (session($key))
                        <x-ui.toast :type="$type" :message="session($key)" />
                    @endif
                @endforeach

                @if (session('undo_transaction_id'))
                    <x-ui.toast
                        type="info"
                        message="Transaksi dihapus."
                        action-label="Urungkan"
                        :action-url="route('transactions.restore', session('undo_transaction_id'))"
                        action-method="POST"
                    />
                @endif
            </div>
        </div>

        @stack('scripts')
    </body>
</html>
