@php
    $id = $name . '_' . Str::random(4);
    $currentValue = $field['value'] ?? '';
    $isMultiple = !empty($field['multiple']) || str_ends_with($name, '[]');
@endphp

<div class="form-group">
    @if(isset($field['label']))
        <label for="{{ $id }}">{{ $field['label'] }}</label>
    @endif
    <select
        name="{{ $name }}"
        id="{{ $id }}"
        class="form-control select2-init w-100 @error($errorName ?? $name) is-invalid @enderror"
        {{ $isMultiple ? 'multiple' : '' }}
        @if(!empty($field['hint'])) aria-describedby="{{ $id }}-hint" @endif
    >
        @if(!$isMultiple)
            <option value="">{{ $field['placeholder'] ?? 'Не обрано' }}</option>
        @endif

        @foreach($field['options'] as $option)
            @php
                $isSelected = false;
                if ($isMultiple) {
                    $isSelected = is_array($currentValue) && in_array($option->id, $currentValue);
                } else {
                    $isSelected = (string)$currentValue === (string)$option->id;
                }
            @endphp

            <option value="{{ $option->id }}" {{ $isSelected ? 'selected' : '' }}>
                {{ $option->display_name ?? $option->title }}
            </option>
        @endforeach
    </select>
    @include('admin.includes.form.fields.hint')

    @error($errorName ?? $name)
    <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>
