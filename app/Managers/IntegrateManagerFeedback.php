<?php

namespace App\Managers;

use Spatie\LaravelData\Data;

class IntegrateManagerFeedback extends BaseIntegrateManager
{
    public function getModuleName(): string
    {
        return 'feedback';
    }

    public function getModuleTitle(): string
    {
        return 'Повідомлення';
    }

    public function getModuleIcon(): string
    {
        return 'fas fa-envelope-open';
    }

    protected function getTableColumns(): array
    {
        return [
            'id' => ['label' => 'ID', 'class' => 'text-center', 'type' => 'id'],
            'name' => ['label' => 'ПІБ', 'class' => ''],
            'email' => ['label' => 'Електронна адреса', 'class' => ''],
        ];
    }

    public function getFields(?Data $model = null): array
    {
        return [
            'name' => [
                'type' => 'string',
                'label' => 'ПІБ',
                'placeholder' => 'Введіть код',
                'column' => 'full',
                'value' => old('name', data_get($model, 'name')),
            ],
            'email' => [
                'type' => 'string',
                'label' => 'Електронна адреса',
                'placeholder' => 'Введіть поштовий індекс',
                'column' => 'full',
                'value' => old('email', data_get($model, 'email')),
            ],
            'phone' => [
                'type' => 'string',
                'label' => 'Телефон',
                'placeholder' => 'Введіть адресу',
                'column' => 'full',
                'value' => old('phone', data_get($model, 'phone')),
            ],
            'message' => [
                'type' => 'string',
                'label' => 'Повідомлення',
                'placeholder' => 'Введіть графік роботи',
                'column' => 'full',
                'value' => old('message', data_get($model, 'message')),
            ],
        ];
    }

    public function getDynamicFields(?Data $model = null): array
    {
        return [];
    }
}
