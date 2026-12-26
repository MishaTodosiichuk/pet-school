<div class="form-group">
    <label>{{ $field['label'] }}</label>
    <div class="custom-file">
        <input type="file"
               name="{{ $name }}"
               class="custom-file-input preview-trigger @error($errorName ?? $name) is-invalid @enderror"
               accept="image/*"
               data-preview-container="#preview-{{ $name }}">
        <label class="custom-file-label">Оберіть файл</label>
    </div>
    <div id="preview-{{ $name }}" class="mt-2 row">
        @if(isset($field['value']))
            <div class="col-12">
                <img src="{{ asset($field['value']) }}"
                     class="img-thumbnail w-100 img-preview-lg"
                     alt="">
            </div>
        @endif
    </div>
</div>
