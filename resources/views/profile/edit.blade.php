<x-app-layout>
    <x-slot name="header">Pengaturan</x-slot>

    @include('pages.settings._nav')

    <div class="max-w-[720px] space-y-6">
        <x-ui.card>
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </x-ui.card>

        <x-ui.card title="Keamanan">
            <div class="max-w-xl space-y-3">
                <p class="text-sm text-neutral-500 dark:text-primary-300">
                    Ganti kata sandi dan kelola sesi perangkat di halaman Pengaturan.
                </p>
                <x-ui.button :href="route('settings.show').'#keamanan'" variant="secondary" size="sm">
                    Buka pengaturan keamanan
                </x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-app-layout>
