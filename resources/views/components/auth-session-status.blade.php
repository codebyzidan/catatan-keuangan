@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'text-sm font-medium text-income dark:text-green-400']) }}>
        {{ $status }}
    </div>
@endif
