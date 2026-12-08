@props([
    'id' => null,
    'name' => '',
    'label' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'type' => 'text',
    'value' => '',
])

@php
    $inputId = $id ?: $name;
    $hintId = $hint ? $inputId.'-hint' : null;
    $errorId = $inputId.'-error';
    $defaultError = is_string($error) && $error !== ''
        ? $error
        : 'Periksa kembali isian ini agar sesuai format.';
    $serverError = $name !== '' && $errors->has($name) ? $errors->first($name) : null;
@endphp

<x-field
    :field-id="$inputId"
    :label="$label"
    :hint="$hint"
    :hint-id="$hintId"
    :error-id="$errorId"
    :server-error="$serverError"
    :default-error="$defaultError"
    :required="$required"
>
    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $type === 'password' || $type === 'file' ? '' : ($name !== '' ? old($name, $value) : $value) }}"
        @required($required)
        @if ($hintId) aria-describedby="{{ $hintId }}" @endif
        data-error="{{ $errorId }}"
        @if ($serverError) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'field-input mt-1.5']) }}
    >
</x-field>
