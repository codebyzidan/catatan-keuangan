<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Saku') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-neutral-900 antialiased dark:bg-primary-950 dark:text-neutral-100">
        <div class="flex min-h-screen flex-col items-center bg-neutral-50 px-5 py-8 sm:justify-center sm:px-0 sm:py-0 dark:bg-primary-950">
            <a href="/" class="text-2xl font-semibold tracking-tight text-primary-700 dark:text-primary-300">
                Saku
            </a>

            <div class="mt-6 w-full border border-neutral-200 bg-white px-6 py-6 sm:max-w-[400px] sm:rounded-lg dark:border-primary-800 dark:bg-primary-900">
                {{ $slot }}
            </div>

            <p class="mt-6 text-xs text-neutral-500 dark:text-primary-300">Manajemen keuangan pribadi</p>
        </div>
    </body>
</html>
