@props([
    'id' => null,
    'name' => '',
    'label' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
])

@php
    $selectId = $id ?: $name;
    $hintId = $hint ? $selectId.'-hint' : null;
    $errorId = $selectId.'-error';
    $defaultError = is_string($error) && $error !== ''
        ? $error
        : 'Pilih salah satu opsi yang tersedia.';
    $serverError = $name !== '' && $errors->has($name) ? $errors->first($name) : null;
@endphp

<x-field
    :field-id="$selectId"
    :label="$label"
    :hint="$hint"
    :hint-id="$hintId"
    :error-id="$errorId"
    :server-error="$serverError"
    :default-error="$defaultError"
    :required="$required"
>
    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @required($required)
        @if ($hintId) aria-describedby="{{ $hintId }}" @endif
        data-error="{{ $errorId }}"
        @if ($serverError) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'field-input mt-1.5']) }}
    >
        {{ $slot }}
    </select>
</x-field>
