@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
@php
    $error = $errors->first($name);
    $described = trim(($hint ? $name.'-hint ' : '').($error ? $name.'-error' : ''));
@endphp
<div data-ui="field">
    <label for="{{ $name }}" class="mb-1 block text-sm font-semibold">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($described) aria-describedby="{{ $described }}" @endif
        @if ($error) aria-invalid="true" @endif
        @if ($error && $errors->keys()[0] === $name) autofocus @endif
        {{ $attributes->class('field') }}>
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1 text-sm text-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $name }}-error" class="mt-1 border-l-4 border-danger pl-2 text-sm font-semibold">{{ $error }}</p>
    @endif
</div>
