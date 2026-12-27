@php
    $uploadsName = str_ends_with($name, '[]')
        ? substr($name, 0, -2) . '_uploads'
        : $name . '_uploads';

    // Помилки валідатор кладе під dot-ключами наявних (images, images.0) і нових (images_uploads.0) зображень
    $errorBase = preg_replace('/\[\]$/', '', $errorName ?? $name);
    $imageErrors = collect([$errorBase, "{$errorBase}.*", "{$errorBase}_uploads", "{$errorBase}_uploads.*"])
        ->flatMap(fn (string $key) => collect($errors->get($key))->flatten())
        ->unique();
@endphp

<div class="form-group">
    <label for="{{ $uploadsName }}">{{ $field['label'] ?? 'Зображення' }}</label>

    <input type="hidden" name="loaded_{{ $errorBase }}" value="{{ $field['loadedIds'] }}">

    <div class="custom-file mb-1">
        <input type="file"
               name="{{ $uploadsName }}[]"
               id="{{ $uploadsName }}"
               class="custom-file-input preview-trigger"
               multiple
               @if(!empty($field['hint'])) aria-describedby="{{ $uploadsName }}-hint" @endif
               data-max-image-kilobytes="{{ $field['maxImageKilobytes'] }}"
               data-max-image-pixels="{{ $field['maxImagePixels'] }}"
               data-max-files="{{ $field['maxUploads'] }}"
               accept="image/jpeg,image/png,image/webp"
               data-preview-container="#preview-{{ str_replace(['[', ']', '__INDEX__'], ['-', '', 'index'], $name) }}">
        <label class="custom-file-label" for="{{ $uploadsName }}">Оберіть нові файли</label>
    </div>

    <small class="text-muted d-block mb-3">
        JPG, PNG або WebP, за один раз не більше ніж {{ $field['maxUploads'] }}. @if($formConfig['maxRequestBytes'])Разом — до {{ intdiv($formConfig['maxRequestBytes'], 1024 * 1024) }} МБ. @endif
        Решту додайте наступним збереженням. Великі фото зменшаться самі.
    </small>

    @include('admin.includes.form.fields.hint', ['id' => $uploadsName])

    <div id="preview-{{ str_replace(['[', ']', '__INDEX__'], ['-', '', 'index'], $name) }}" class="row">
        @if(isset($field['images']))
            @foreach($field['images'] as $image)
                <div class="col-md-2 col-sm-4 mb-2 existing-image" data-id="{{ $image['id'] }}">
                    <div class="position-relative">
                        <img src="{{ $image['url'] }}"
                             alt="{{ $image['alt'] ?? '' }}"
                             class="img-thumbnail img-preview">

                        <input type="hidden"
                               name="{{ str_ends_with($name, '[]') ? $name : $name . '[]' }}"
                               value="{{ $image['id'] }}">

                        <button type="button"
                                class="btn btn-danger btn-sm position-absolute img-preview-remove"
                                aria-label="Прибрати зображення">
                            &times;
                        </button>
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    @foreach($imageErrors as $message)
        <span class="text-danger small d-block">{{ $message }}</span>
    @endforeach
</div>
