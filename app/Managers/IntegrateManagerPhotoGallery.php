<?php

declare(strict_types=1);

namespace App\Managers;

use Spatie\LaravelData\Data;

class IntegrateManagerPhotoGallery extends BaseIntegrateManager
{
    public function getModuleName(): string
    {
        return 'gallery';
    }

    public function getModuleTitle(): string
    {
        return 'Галереї';
    }

    public function getModuleIcon(): string
    {
        return 'fas fa-images';
    }

    protected function getTableColumns(): array
    {
        return [
            'id' => ['label' => 'ID', 'class' => 'text-center', 'type' => 'id'],
            'title' => ['label' => 'Назва', 'class' => ''],
            'key' => ['label' => 'Ключ', 'class' => ''],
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
            'key' => [
                'type' => 'string',
                'label' => 'Ключ',
                'placeholder' => 'Введіть ключ',
                'column' => 'side',
                'value' => old('key', data_get($model, 'key')),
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
