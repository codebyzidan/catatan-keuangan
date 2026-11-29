@props([
    'label' => null,
    'name',
    'options' => [],
    'value' => null,
    'placeholder' => 'Pilih …',
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'id' => null,
])

@php
    $selectId = $id ?? $name;
    $bag = $errors ?? null;
    $message = $error ?? ($bag?->has($name) ? $bag->first($name) : null);
    $selected = old($name, $value);
    $describedBy = $message ? $selectId.'-error' : ($hint ? $selectId.'-hint' : null);
@endphp

<div>
    @if ($label)
        <label for="{{ $selectId }}" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
            {{ $label }}
            @if ($required)
                <span class="text-expense" aria-hidden="true">*</span>
                <span class="sr-only">wajib diisi</span>
            @endif
        </label>
    @endif

    <div class="relative mt-1">
        <select
            id="{{ $selectId }}"
            name="{{ $name }}"
            @if ($required) required @endif
            @disabled($disabled)
            @if ($message) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => 'block h-10 w-full appearance-none rounded-md border-neutral-300 bg-white px-3 pr-9 text-sm text-neutral-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-100 disabled:cursor-not-allowed disabled:bg-neutral-100 disabled:text-neutral-500 dark:border-primary-700 dark:bg-primary-950 dark:text-neutral-100 dark:focus:border-primary-400 dark:focus:ring-primary-800']) }}
        >
            @if ($placeholder)
                <option value="" disabled @selected($selected === null || $selected === '')>{{ $placeholder }}</option>
            @endif

            @if ($slot->isNotEmpty())
                {{ $slot }}
            @else
                @foreach ($options as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" @selected((string) $selected === (string) $optionValue)>{{ $optionLabel }}</option>
                @endforeach
            @endif
        </select>

        <x-ui.icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400" />
    </div>

    @if ($message)
        <p id="{{ $selectId }}-error" class="mt-1.5 text-xs text-expense dark:text-red-400">{{ $message }}</p>
    @elseif ($hint)
        <p id="{{ $selectId }}-hint" class="mt-1.5 text-xs text-neutral-500 dark:text-primary-300">{{ $hint }}</p>
    @endif
</div>
