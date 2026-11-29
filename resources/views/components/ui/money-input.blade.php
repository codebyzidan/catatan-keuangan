@props([
    'label' => 'Nominal',
    'name' => 'amount',
    'value' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
])

@php
    $inputId = 'money-'.$name;
    $bag = $errors ?? null;
    $message = $error ?? ($bag?->has($name) ? $bag->first($name) : null);
    $initial = old($name, $value);
    $display = is_numeric($initial) ? \App\Support\Money::formatPlain((int) $initial) : $initial;
    $describedBy = $message ? $inputId.'-error' : ($hint ? $inputId.'-hint' : null);
@endphp

<div>
    <label for="{{ $inputId }}" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
        {{ $label }}
        @if ($required)
            <span class="text-expense" aria-hidden="true">*</span>
            <span class="sr-only">wajib diisi</span>
        @endif
    </label>

    <div class="relative mt-1">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-neutral-500 dark:text-primary-300">Rp</span>

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="text"
            value="{{ $display }}"
            inputmode="numeric"
            autocomplete="off"
            @if ($required) required @endif
            @if ($message) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            x-on:input="let digits = $el.value.replace(/\D/g, ''); $el.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
            {{ $attributes->merge(['class' => 'block h-10 w-full rounded-md border-neutral-300 bg-white pr-3 pl-9 text-sm text-neutral-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:border-primary-700 dark:bg-primary-950 dark:text-neutral-100 dark:focus:border-primary-400 dark:focus:ring-primary-800']) }}
        >
    </div>

    @if ($message)
        <p id="{{ $inputId }}-error" class="mt-1.5 text-xs text-expense dark:text-red-400">{{ $message }}</p>
    @elseif ($hint)
        <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs text-neutral-500 dark:text-primary-300">{{ $hint }}</p>
    @endif
</div>
