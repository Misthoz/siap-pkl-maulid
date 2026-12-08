@props([
    'type' => 'info',
    'title' => null,
])

@php
    $config = match ($type) {
        'success' => [
            'bg' => 'bg-success-bg',
            'border' => 'border-success',
            'textColor' => 'text-success-text',
        ],
        'warning' => [
            'bg' => 'bg-warning-bg',
            'border' => 'border-warning',
            'textColor' => 'text-warning-text',
        ],
        'error' => [
            'bg' => 'bg-error-bg',
            'border' => 'border-error',
            'textColor' => 'text-error-text',
        ],
        default => [
            'bg' => 'bg-primary-tint',
            'border' => 'border-primary',
            'textColor' => 'text-primary',
        ],
    };
@endphp

<div {{ $attributes->merge(['class' => "{$config['bg']} border-l-[3px] {$config['border']} rounded-none px-4 py-3 flex items-start gap-3"]) }}>
    <span aria-hidden="true" class="mt-0.5 shrink-0 {{ $config['textColor'] }}">
        @if ($type === 'success')
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
        @elseif ($type === 'warning')
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
            </svg>
        @elseif ($type === 'error')
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
        @else
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
            </svg>
        @endif
    </span>

    <div class="min-w-0 flex-1 space-y-1">
        @if ($title)
            <p class="type-body-emphasis {{ $config['textColor'] }}">{{ $title }}</p>
        @endif
        <div class="type-body-sm {{ $config['textColor'] }}">
            {{ $slot }}
        </div>
    </div>
</div>
