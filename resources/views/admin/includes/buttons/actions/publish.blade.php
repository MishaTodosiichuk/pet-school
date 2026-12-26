<div class="custom-control custom-switch">
    <input type="checkbox"
           class="custom-control-input publish-switch"
           id="publish-{{ data_get($action, 'id') }}"
           aria-label="Опубліковано"
           data-id="{{ data_get($action, 'id') }}"
           data-url="{{ str_replace(':id', data_get($action, 'id'), $routes['publish'] ?? '') }}"
        {{ data_get($action, 'publish') ? 'checked' : '' }}>
    <label class="custom-control-label" for="publish-{{ data_get($action, 'id') }}"></label>
</div>
