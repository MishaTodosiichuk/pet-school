{{--
    Поля форми, розкладені за колонками (full, main, side; без column — full).
    $fields — поля з менеджера модуля; $prefix — ім'я блоку в запиті (blocks[0]), лише для динамічних блоків.
--}}
@php
    use App\Enums\FieldColumn;

    $columnClasses = [
        FieldColumn::Full->value => 'col-12',
        FieldColumn::Main->value => 'col-md-8',
        FieldColumn::Side->value => 'col-md-4',
    ];
    $fieldsByColumn = collect($fields)->groupBy(fn (array $field) => ($field['column'] ?? FieldColumn::Full)->value, preserveKeys: true);
@endphp

@foreach($columnClasses as $column => $columnClass)
    @continue(! $fieldsByColumn->has($column))

    <section class="{{ $columnClass }}">
        <div class="card card-primary card-outline">
            <div class="card-body">
                @foreach($fieldsByColumn[$column] as $name => $field)
                    @includeIf(
                        "admin.includes.form.fields." . $field['type']->value,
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
@endforeach
