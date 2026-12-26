@include('admin.includes.action-notification')

<form action="{{ $formConfig['action'] }}" method="post" enctype="multipart/form-data"
      data-max-bytes="{{ $formConfig['maxRequestBytes'] }}">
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
                        >
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>

                    <div class="card-body">
                        @php
                            // Блоки готує менеджер (BaseIntegrateManager::getDynamicItems): з old() чи із запису
                            $dynamicName = $formConfig['dynamicName'];
                            $dynamicItems = $formConfig['dynamicItems'];

                            // Порожня форма показує один порожній блок; незаповненим сервіс його не зберігає
                            if ($dynamicItems->isEmpty()) {
                                $dynamicItems = collect([null]);
                            }
                        @endphp


                        <div id="page-blocks-wrapper" class="row">
                            @foreach($dynamicItems as $index => $block)
                                @include('admin.includes.form.page-block-item', [
                                    'index' => $index,
                                    'prefix' => "{$dynamicName}[$index]",
                                    'oldPrefix' => "{$dynamicName}.$index",
                                    'block' => $block,
                                ])
                            @endforeach
                        </div>

                        <template id="page-block-template">
                            @include('admin.includes.form.page-block-item', [
                                'index' => '__INDEX__',
                                'prefix' => $dynamicName . '[__INDEX__]',
                                'oldPrefix' => $dynamicName . '.__INDEX__',
                                'block' => null,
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
