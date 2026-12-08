@props([
    'fieldId',
    'label' => null,
    'hint' => null,
    'hintId' => null,
    'errorId',
    'serverError' => null,
    'defaultError' => 'Periksa kembali isian ini.',
    'required' => false,
])

@php
    $normalizedLabel = $label ? mb_strtolower($label) : '';
    $hasRequirementTag = $label && (str_contains($normalizedLabel, '(wajib)') || str_contains($normalizedLabel, '(opsional)'));
@endphp

<div>
    @if ($label)
        <label for="{{ $fieldId }}" class="block type-body-emphasis text-ink">
            {{ $label }}@if (!$hasRequirementTag) <span class="font-normal text-ink-muted">{{ $required ? '(wajib)' : '(opsional)' }}</span>@endif
        </label>
    @endif

    @if ($hint)
        <span id="{{ $hintId }}" class="mt-1 block type-body-sm text-ink-muted">{{ $hint }}</span>
    @endif

    {{ $slot }}

    <div id="{{ $errorId }}" class="field-error-msg">
        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
        </svg>
        <span>{{ $serverError ?: $defaultError }}</span>
    </div>
</div>
