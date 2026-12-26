{{--
    Динамічний блок форми. $index — індекс блоку в запиті (у шаблоні нового блоку — __INDEX__), $prefix — ім'я блоку в
    запиті (blocks[0]), $id — id наявного блоку, $fields — поля зі значеннями (BaseIntegrateManager::getDynamicItems).
--}}
<div class="page-block-item col-12 border rounded p-3 mb-3" data-index="{{ $index }}">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">
            Блок <span class="block-number">{{ is_numeric($index) ? $index + 1 : '__NUMBER__' }}</span>
        </h5>

        <button type="button" class="btn btn-sm btn-danger remove-page-block" aria-label="Видалити блок">
            <i class="fas fa-trash"></i>
        </button>
    </div>

    <div class="row">
        @include('admin.includes.form.sections.columns', ['fields' => $fields, 'prefix' => $prefix])
    </div>

    <input
        type="hidden"
        name="{{ $prefix }}[sort_order]"
        value="{{ is_numeric($index) ? $index : '__INDEX__' }}"
        class="block-sort-order"
    >

    @if($id)
        <input type="hidden" name="{{ $prefix }}[id]" value="{{ $id }}">
    @endif
</div>
