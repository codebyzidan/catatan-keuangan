@props([
    'label' => null,
    'name',
    'value' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
    'rows' => 3,
    'id' => null,
])

@php
    $textareaId = $id ?? $name;
    $bag = $errors ?? null;
    $message = $error ?? ($bag?->has($name) ? $bag->first($name) : null);
    $describedBy = $message ? $textareaId.'-error' : ($hint ? $textareaId.'-hint' : null);
@endphp

<div>
    @if ($label)
        <label for="{{ $textareaId }}" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
            {{ $label }}
            @if ($required)
                <span class="text-expense" aria-hidden="true">*</span>
                <span class="sr-only">wajib diisi</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $textareaId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        @if ($message) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-md border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:border-primary-700 dark:bg-primary-950 dark:text-neutral-100 dark:focus:border-primary-400 dark:focus:ring-primary-800']) }}
    >{{ old($name, $value) }}</textarea>

    @if ($message)
        <p id="{{ $textareaId }}-error" class="mt-1.5 text-xs text-expense dark:text-red-400">{{ $message }}</p>
    @elseif ($hint)
        <p id="{{ $textareaId }}-hint" class="mt-1.5 text-xs text-neutral-500 dark:text-primary-300">{{ $hint }}</p>
    @endif
</div>
