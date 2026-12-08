@props([
    'variant' => 'neutral',
    'label' => null,
])

@php
    $classes = match ($variant) {
        'warning' => 'bg-warning-bg text-warning-text',
        'success' => 'bg-success-bg text-success-text',
        'error', 'danger' => 'bg-error-bg text-error-text',
        'info' => 'bg-primary-tint text-primary',
        default => 'bg-surface-2 text-ink',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-none h-6 px-2.5 type-caption font-semibold whitespace-nowrap {$classes}"]) }}>
    {{ $label ?? $slot }}
</span>
