@php
    $id = str_replace(['[', ']'], ['_', ''], $name);
@endphp

<div class="form-group">
    <label for="{{ $id }}">{{ $field['label'] }}</label>
    <textarea name="{{ $name }}"
              id="{{ $id }}"
              class="form-control summernote @error($errorName ?? $name) is-invalid @enderror"
              rows="{{ $field['rows'] ?? 5 }}"
              placeholder="{{ $field['placeholder'] ?? '' }}">{{ $field['value'] ?? '' }}</textarea>
    @error($errorName ?? $name)
    <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>
