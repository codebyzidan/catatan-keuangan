<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-neutral-900 dark:text-neutral-100">Masuk</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-primary-300">Gunakan akun pemilik untuk mengakses Saku.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-5">
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-5 flex items-center justify-between gap-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-neutral-300 text-primary-700 shadow-sm focus:ring-primary-500 dark:border-primary-700 dark:bg-primary-950 dark:focus:ring-primary-500 dark:focus:ring-offset-primary-900" name="remember">
                <span class="ms-2 text-sm text-neutral-600 dark:text-primary-300">Ingat saya</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm text-primary-700 hover:underline dark:text-primary-300" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <x-primary-button class="mt-6 w-full">
            Masuk
        </x-primary-button>
    </form>
</x-guest-layout>
