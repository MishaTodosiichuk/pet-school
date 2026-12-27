@include('admin.includes.help', ['help' => $formConfig['help']])

<div class="row">
    <div class="col-md-12 form-group">
        <div class="card card-outline">
            <div class="card-body">
                @include('admin.includes.buttons.form.close')
            </div>
        </div>
    </div>
    <section class="col-12">
        <div class="card card-primary card-outline">
            <div class="card-body">
                @foreach($formConfig['fields'] as $field)
                    <div class="form-group">
                        <strong class="d-block mb-2">{{ $field['label'] }}</strong>
                        {{-- Без пробілів навколо значення: клас показує і переноси рядків, і відступи --}}
                        <span class="form-control h-auto field-value">{{ $field['value'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</div>
