@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'block w-full rounded-md border-neutral-300 bg-white text-neutral-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-100 disabled:cursor-not-allowed disabled:bg-neutral-100 disabled:text-neutral-500 dark:border-primary-700 dark:bg-primary-950 dark:text-neutral-100 dark:focus:border-primary-400 dark:focus:ring-primary-800']) }}>
