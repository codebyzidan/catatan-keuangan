<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-neutral-900 dark:text-neutral-100">Konfirmasi kata sandi</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-primary-300">
            Ini area terlindungi. Masukkan kata sandi Anda untuk melanjutkan.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <x-primary-button class="mt-6 w-full">
            Konfirmasi
        </x-primary-button>
    </form>
</x-guest-layout>
