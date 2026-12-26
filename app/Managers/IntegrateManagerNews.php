<?php

declare(strict_types=1);

namespace App\Managers;

use Spatie\LaravelData\Data;

class IntegrateManagerNews extends BaseIntegrateManager
{
    public function getModuleName(): string
    {
        return 'news';
    }

    public function getModuleTitle(): string
    {
        return 'Новини';
    }

    public function getModuleIcon(): string
    {
        return 'far fa-newspaper';
    }

    protected function getTableColumns(): array
    {
        return [
            'id' => ['label' => 'ID', 'class' => 'text-center', 'type' => 'id'],
            'title' => ['label' => 'Назва', 'class' => ''],
            'description' => ['label' => 'Опис', 'class' => '', 'type' => 'html'],
            'publish' => ['label' => 'Опублікований', 'class' => 'text-center', 'type' => 'switch'],
        ];
    }

    public function getFields(?Data $model = null): array
    {
        return [
            'title' => [
                'type' => 'string',
                'label' => 'Назва',
                'placeholder' => 'Введіть назву',
                'column' => 'main',
                'value' => old('title', data_get($model, 'title')),
            ],
            'slug' => [
                'type' => 'string',
                'label' => 'Слаг',
                'placeholder' => 'Введіть слаг',
                'column' => 'main',
                'value' => old('slug', data_get($model, 'slug')),
            ],
            'description' => [
                'type' => 'text',
                'label' => 'Опис',
                'placeholder' => 'Введіть опис',
                'column' => 'main',
                'value' => old('description', data_get($model, 'description')),
            ],
            'publish' => [
                'type' => 'switch',
                'label' => 'Опублікувати',
                'column' => 'side',
                'value' => old('publish', data_get($model, 'publish')),
            ],
            'images' => $this->imagesField('Галерея', $model),
        ];
    }

    public function getDynamicFields(?Data $model = null): array
    {
        return [];
    }
}
