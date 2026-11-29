<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-neutral-900 dark:text-neutral-100">Lupa kata sandi</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-primary-300">
            Masukkan email terdaftar. Kami akan mengirim tautan untuk membuat kata sandi baru.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="mt-6 w-full">
            Kirim tautan reset
        </x-primary-button>

        <a class="mt-4 block text-center text-sm text-primary-700 hover:underline dark:text-primary-300" href="{{ route('login') }}">
            Kembali ke halaman masuk
        </a>
    </form>
</x-guest-layout>
