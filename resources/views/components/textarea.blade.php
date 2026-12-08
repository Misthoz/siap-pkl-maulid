@props([
    'id' => null,
    'name' => '',
    'label' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'rows' => 3,
    'value' => '',
])

@php
    $textareaId = $id ?: $name;
    $hintId = $hint ? $textareaId.'-hint' : null;
    $errorId = $textareaId.'-error';
    $defaultError = is_string($error) && $error !== ''
        ? $error
        : 'Periksa kembali isian teks ini.';
    $serverError = $name !== '' && $errors->has($name) ? $errors->first($name) : null;
@endphp

<x-field
    :field-id="$textareaId"
    :label="$label"
    :hint="$hint"
    :hint-id="$hintId"
    :error-id="$errorId"
    :server-error="$serverError"
    :default-error="$defaultError"
    :required="$required"
>
    <textarea
        id="{{ $textareaId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @required($required)
        @if ($hintId) aria-describedby="{{ $hintId }}" @endif
        data-error="{{ $errorId }}"
        @if ($serverError) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'field-input mt-1.5']) }}
    >{{ $name !== '' ? old($name, $value) : $value }}</textarea>
</x-field>
