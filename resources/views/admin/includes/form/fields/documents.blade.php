@php
    $fileValue = $field['value'] ?? null;

    $uniqueId = str_replace(['[', ']'], ['_', ''], $name);
@endphp

<div class="form-group">
    <label for="{{ $uniqueId }}">{{ $field['label'] }}</label>

    @if($fileValue)
        <div class="mb-2">
            <a href="{{ Storage::disk('public')->url($fileValue) }}" target="_blank" class="btn btn-xs btn-outline-info">
                Поточний файл
            </a>
        </div>
    @endif

    <div class="custom-file">
        <input
            type="file"
            name="{{ $name }}"
            id="{{ $uniqueId }}"
            class="custom-file-input"
            @if(!empty($field['hint'])) aria-describedby="{{ $uniqueId }}-hint" @endif
            accept=".{{ implode(',.', $field['extensions']) }}"
        >

        <label class="custom-file-label" for="{{ $uniqueId }}">
            {{ $fileValue ? 'Замінити документ' : 'Оберіть документ' }}
        </label>
    </div>

    <small class="text-muted">PDF, Word або Excel, до {{ intdiv($field['maxKilobytes'], 1024) }} МБ</small>
    @include('admin.includes.form.fields.hint', ['id' => $uniqueId])

    @error($errorName ?? $name)
    <span class="text-danger small">{{ $message }}</span>
    @enderror
</div>
