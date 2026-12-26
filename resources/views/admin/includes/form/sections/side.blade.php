@if($sideFields->isNotEmpty())
    <section class="col-md-4">
        <div class="card card-primary card-outline">
            <div class="card-body">
                @foreach($sideFields as $name => $field)
                    @includeIf(
                        "admin.includes.form.fields." . $field['type'],
                        array_merge(
                            [
                                'name' => isset($prefix)
                                    ? $prefix . '[' . $name . ']'
                                    : $name,
                                // Валідатор повертає помилки вкладених полів під dot-ключем (blocks.0.title), а не
                                // під іменем інпута blocks[0][title]
                                'errorName' => isset($prefix)
                                    ? str_replace(['[', ']'], ['.', ''], $prefix) . '.' . $name
                                    : $name,
                            ],
                            $field
                        )
                    )
                @endforeach
            </div>
        </div>
    </section>
@endif
