@props([
    'surface' => 'canvas',
    'padding' => 'md',
    'interactive' => false,
    'href' => null,
])

@php
    $bgClass = $surface === 'layer' ? 'bg-surface-1' : 'bg-canvas';
    $padClass = match ($padding) {
        'none' => 'p-0',
        'sm' => 'p-4',
        'lg' => 'p-6 sm:p-8',
        default => 'p-6',
    };
    $interactiveClass = ($interactive || $href)
        ? 'transition-colors duration-150 hover:border-primary'
        : '';
    $classes = trim("block rounded-none border border-hairline {$bgClass} {$padClass} {$interactiveClass}");
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <div {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </div>
@endif
