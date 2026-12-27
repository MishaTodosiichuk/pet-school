<?php

declare(strict_types=1);

namespace App\Managers;

use App\Services\Page\PageServiceInterface;
use Spatie\LaravelData\Data;

class IntegrateManagerPage extends BaseIntegrateManager
{
    public function getModuleName(): string
    {
        return 'page';
    }

    public function getModuleTitle(): string
    {
        return 'Інформація на сторінках';
    }

    public function getModuleIcon(): string
    {
        return 'fas fa-info-circle';
    }

    public function getFields(?Data $model = null): array
    {
        return [
            'title' => [
                'type' => 'string',
                'label' => 'Назва',
                'placeholder' => 'Введіть назву',
                'column' => 'full',
                'value' => old('title', data_get($model, 'title')),
            ],
        ];
    }

    public function getDynamicFields(?Data $model = null): array
    {
        return [
            'title' => [
                'type' => 'string',
                'label' => 'Назва',
                'placeholder' => 'Введіть назву',
                'column' => 'main',
                'value' => null,
            ],

            'text' => [
                'type' => 'text',
                'label' => 'Опис',
                'placeholder' => 'Введіть опис',
                'column' => 'main',
                'value' => null,
            ],

            'file' => [
                'type' => 'documents',
                'label' => 'Файли',
                'placeholder' => 'Оберіть файл',
                'extensions' => PageServiceInterface::BLOCK_FILE_EXTENSIONS,
                'maxKilobytes' => PageServiceInterface::BLOCK_FILE_MAX_KILOBYTES,
                'column' => 'main',
                'value' => null,
            ],

            'publish' => [
                'type' => 'switch',
                'label' => 'Опублікувати',
                'column' => 'side',
                'value' => true,
            ],
        ];
    }

    public function getDynamicRelation(): ?string
    {
        return 'blocks';
    }
}
