@php
    $id = str_replace(['[', ']'], ['_', ''], $name);
@endphp

<div class="form-group">
    <label for="{{ $id }}">{{ $field['label'] }}</label>
    <textarea name="{{ $name }}"
              id="{{ $id }}"
              class="form-control summernote @error($errorName ?? $name) is-invalid @enderror"
              @if(!empty($field['hint'])) aria-describedby="{{ $id }}-hint" @endif
              @isset($field['imageUploadUrl']) data-image-upload-url="{{ $field['imageUploadUrl'] }}" data-max-image-kilobytes="{{ $field['maxImageKilobytes'] }}" data-max-image-pixels="{{ $field['maxImagePixels'] }}" @endisset
              rows="{{ $field['rows'] ?? 5 }}"
              placeholder="{{ $field['placeholder'] ?? '' }}">{{ $field['value'] ?? '' }}</textarea>
    @include('admin.includes.form.fields.hint')
    @error($errorName ?? $name)
    <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>
