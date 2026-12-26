@php
    $id = str_replace(['[', ']'], ['_', ''], $name);
@endphp

<div class="form-group">
    <label for="{{ $id }}">{{ $field['label'] }}</label>
    <input type="text"
           id="{{ $id }}"
           name="{{ $name }}"
           class="form-control @error($errorName ?? $name) is-invalid @enderror"
           placeholder="{{ $field['placeholder'] ?? '' }}"
           value="{{ $field['value'] ?? '' }}">
    @error($errorName ?? $name)
    <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>
