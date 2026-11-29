<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex h-10 items-center justify-center gap-2 rounded-md border border-transparent bg-primary-700 px-4 text-sm font-medium text-white transition-colors hover:bg-primary-600 active:bg-primary-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 dark:bg-primary-500 dark:hover:bg-primary-400 dark:active:bg-primary-600 dark:focus-visible:ring-offset-primary-900']) }}>
    {{ $slot }}
</button>
