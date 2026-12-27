@include('admin.includes.action-notification')
@include('admin.includes.help', ['help' => $formConfig['help']])

<form action="{{ $formConfig['action'] }}" method="post" enctype="multipart/form-data"
      data-max-bytes="{{ $formConfig['maxRequestBytes'] }}"
      data-max-files="{{ $formConfig['maxRequestFiles'] }}"
      data-max-fields="{{ $formConfig['maxRequestFields'] }}">
    @csrf

    @if($formConfig['method'] === 'patch')
        @method('PATCH')
    @endif

    <div class="row">
        <div class="col-md-12 form-group">
            <div class="card card-outline">
                <div class="card-body">
                    @include('admin.includes.buttons.form.all-buttons')
                </div>
            </div>
        </div>

        @include('admin.includes.form.sections.columns', ['fields' => $formConfig['fields'] ?? []])

        @if(!empty($formConfig['dynamicFields']))
            <section class="col-12">
                <div class="card card-primary card-outline">
                    <div class="card-header d-flex justify-content-between align-items-center w-100 border-0 custom-card-header">
                        <h3 class="card-title">Динамічні блоки</h3>

                        <button
                            type="button"
                            class="btn btn-sm btn-success d-flex align-items-center justify-content-center btn-square-sm"
                            id="add-page-block"
                            aria-label="Додати блок"
                        >
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>

                    <div class="card-body">
                        <input type="hidden" name="loaded_{{ $formConfig['dynamicName'] }}" value="{{ $formConfig['dynamicLoadedIds'] }}">

                        <div id="page-blocks-wrapper" class="row">
                            @foreach($formConfig['dynamicItems'] as $index => $block)
                                @include('admin.includes.form.page-block-item', [
                                    'index' => $index,
                                    'prefix' => "{$formConfig['dynamicName']}[{$index}]",
                                    'id' => $block['id'],
                                    'fields' => $block['fields'],
                                ])
                            @endforeach
                        </div>

                        <template id="page-block-template">
                            @include('admin.includes.form.page-block-item', [
                                'index' => '__INDEX__',
                                'prefix' => $formConfig['dynamicName'] . '[__INDEX__]',
                                'id' => null,
                                'fields' => $formConfig['dynamicFields'],
                            ])
                        </template>
                    </div>
                </div>
            </section>
        @endif

        <div class="col-md-12 form-group">
            <div class="card card-outline">
                <div class="card-body">
                    @include('admin.includes.buttons.form.all-buttons')
                </div>
            </div>
        </div>
    </div>
</form>
