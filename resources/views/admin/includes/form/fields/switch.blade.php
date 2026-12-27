<div class="form-group">
    <div class="custom-control custom-switch">
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox"
               name="{{ $name }}"
               value="1"
               class="custom-control-input"
               id="{{ $name }}"
            @if(!empty($field['hint'])) aria-describedby="{{ $name }}-hint" @endif
            {{ ! empty($field['value']) ? 'checked' : '' }}>
        <label class="custom-control-label" for="{{ $name }}">
            {{ $field['label'] }}
        </label>
    </div>
    @include('admin.includes.form.fields.hint', ['id' => $name])

    @error($errorName ?? $name)
    <span class="text-danger small">{{ $message }}</span>
    @enderror
</div>
