<x-app-layout>
    <x-slot name="header">Pengaturan</x-slot>

    @include('pages.settings._nav')

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card id="keamanan" title="Keamanan">
                <form method="POST" action="{{ route('settings.password.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <x-ui.input
                        name="current_password"
                        type="password"
                        label="Kata sandi saat ini"
                        required
                        autocomplete="current-password"
                    />

                    <x-ui.input
                        name="password"
                        type="password"
                        label="Kata sandi baru"
                        hint="Minimal 8 karakter dan berbeda dari kata sandi saat ini."
                        required
                        autocomplete="new-password"
                    />

                    <x-ui.input
                        name="password_confirmation"
                        type="password"
                        label="Konfirmasi kata sandi baru"
                        required
                        autocomplete="new-password"
                    />

                    <div class="flex justify-end">
                        <x-ui.button type="submit">Simpan kata sandi</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card title="Sesi aktif">
                @if ($sessions->isEmpty())
                    <x-ui.empty-state
                        title="Tidak ada sesi tercatat"
                        description="Sesi muncul setelah Anda masuk dari perangkat."
                        icon="users"
                    />
                @else
                    <div class="divide-y divide-neutral-200 dark:divide-primary-800">
                        @foreach ($sessions as $session)
                            <div class="flex flex-col gap-3 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-neutral-100 text-neutral-500 dark:bg-primary-800 dark:text-primary-300">
                                        <x-ui.icon name="users" class="h-4 w-4" />
                                    </span>

                                    <div class="min-w-0">
                                        <p class="flex flex-wrap items-center gap-2 text-sm font-medium text-neutral-900 dark:text-neutral-100">
                                            {{ $session->device }}
                                            @if ($session->is_current)
                                                <x-ui.badge variant="success">Perangkat ini</x-ui.badge>
                                            @endif
                                        </p>
                                        <p class="mt-0.5 text-xs text-neutral-500 dark:text-primary-300">
                                            {{ $session->ip_address ?: 'IP tidak diketahui' }}
                                            · {{ $session->last_active->locale('id')->diffForHumans() }}
                                        </p>
                                    </div>
                                </div>

                                @unless ($session->is_current)
                                    <form method="POST" action="{{ route('settings.sessions.destroy', $session->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="ghost" size="sm">Akhiri sesi</x-ui.button>
                                    </form>
                                @endunless
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-5 border-t border-neutral-200 pt-4 dark:border-primary-800">
                        <form method="POST" action="{{ route('settings.sessions.destroy-others') }}">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="secondary" size="sm">
                                Akhiri semua perangkat lain
                            </x-ui.button>
                        </form>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Profil">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-medium text-neutral-500 uppercase dark:text-primary-300">Nama</dt>
                        <dd class="mt-0.5 text-neutral-900 dark:text-neutral-100">{{ auth()->user()->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-neutral-500 uppercase dark:text-primary-300">Email</dt>
                        <dd class="mt-0.5 break-all text-neutral-900 dark:text-neutral-100">{{ auth()->user()->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-neutral-500 uppercase dark:text-primary-300">Login terakhir</dt>
                        <dd class="mt-0.5 text-neutral-900 dark:text-neutral-100">
                            {{ auth()->user()->last_login_at ? auth()->user()->last_login_at->locale('id')->translatedFormat('d F Y H:i') : 'Belum tercatat' }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-5">
                    <x-ui.button :href="route('profile.edit')" variant="secondary" size="sm">
                        Ubah profil
                    </x-ui.button>
                </div>
            </x-ui.card>

            <x-ui.card title="Data master">
                <div class="space-y-2 text-sm">
                    <a href="{{ route('accounts.index') }}" class="flex items-center justify-between rounded-md px-3 py-2 text-neutral-700 transition-colors hover:bg-neutral-100 dark:text-neutral-200 dark:hover:bg-primary-800">
                        <span class="flex items-center gap-2">
                            <x-ui.icon name="wallet" class="h-4 w-4" />
                            Akun & dompet
                        </span>
                        <span class="text-neutral-500 dark:text-primary-300">{{ auth()->user()->accounts()->count() }}</span>
                    </a>

                    <a href="{{ route('categories.index') }}" class="flex items-center justify-between rounded-md px-3 py-2 text-neutral-700 transition-colors hover:bg-neutral-100 dark:text-neutral-200 dark:hover:bg-primary-800">
                        <span class="flex items-center gap-2">
                            <x-ui.icon name="chart-pie" class="h-4 w-4" />
                            Kategori
                        </span>
                        <span class="text-neutral-500 dark:text-primary-300">{{ auth()->user()->categories()->count() }}</span>
                    </a>
                </div>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
