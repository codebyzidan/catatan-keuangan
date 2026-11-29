@props([
    'label' => null,
    'name',
    'type' => 'text',
    'value' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'id' => null,
])

@php
    $inputId = $id ?? $name;
    $bag = $errors ?? null;
    $message = $error ?? ($bag?->has($name) ? $bag->first($name) : null);
    $describedBy = $message ? $inputId.'-error' : ($hint ? $inputId.'-hint' : null);
@endphp

<div>
    @if ($label)
        <label for="{{ $inputId }}" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
            {{ $label }}
            @if ($required)
                <span class="text-expense" aria-hidden="true">*</span>
                <span class="sr-only">wajib diisi</span>
            @endif
        </label>
    @endif

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        @if ($required) required @endif
        @disabled($disabled)
        @if ($message) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'mt-1 block h-10 w-full rounded-md border-neutral-300 bg-white px-3 text-sm text-neutral-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-100 disabled:cursor-not-allowed disabled:bg-neutral-100 disabled:text-neutral-500 dark:border-primary-700 dark:bg-primary-950 dark:text-neutral-100 dark:focus:border-primary-400 dark:focus:ring-primary-800']) }}
    >

    @if ($message)
        <p id="{{ $inputId }}-error" class="mt-1.5 text-xs text-expense dark:text-red-400">{{ $message }}</p>
    @elseif ($hint)
        <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs text-neutral-500 dark:text-primary-300">{{ $hint }}</p>
    @endif
</div>
