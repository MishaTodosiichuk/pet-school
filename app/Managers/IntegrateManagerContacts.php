<?php

declare(strict_types=1);

namespace App\Managers;

use Spatie\LaravelData\Data;

class IntegrateManagerContacts extends BaseIntegrateManager
{
    public function getModuleName(): string
    {
        return 'contact';
    }

    public function getModuleTitle(): string
    {
        return 'Контакти';
    }

    public function getModuleIcon(): string
    {
        return 'fas fa-address-card';
    }

    protected function getTableColumns(): array
    {
        return [
            'id' => ['label' => 'ID', 'class' => 'text-center', 'type' => 'id'],
            'code_edrpou' => ['label' => 'Код', 'class' => ''],
            'address' => ['label' => 'Адреса', 'class' => ''],
            'schedule' => ['label' => 'Розклад', 'class' => ''],
            'email' => ['label' => 'Електронна адреса', 'class' => ''],
        ];
    }

    public function getFields(?Data $model = null): array
    {
        return [
            'code_edrpou' => [
                'type' => 'string',
                'label' => 'Код ЄДРПОУ',
                'placeholder' => 'Введіть код',
                'column' => 'full',
                'value' => old('code_edrpou', data_get($model, 'code_edrpou')),
            ],
            'zip_code' => [
                'type' => 'string',
                'label' => 'Поштовий індекс',
                'placeholder' => 'Введіть поштовий індекс',
                'column' => 'full',
                'value' => old('zip_code', data_get($model, 'zip_code')),
            ],
            'address' => [
                'type' => 'string',
                'label' => 'Адреса',
                'placeholder' => 'Введіть адресу',
                'column' => 'full',
                'value' => old('address', data_get($model, 'address')),
            ],
            'schedule' => [
                'type' => 'string',
                'label' => 'Графік роботи',
                'placeholder' => 'Введіть графік роботи',
                'column' => 'full',
                'value' => old('schedule', data_get($model, 'schedule')),
            ],
            'email' => [
                'type' => 'string',
                'label' => 'E-Mail адреса',
                'placeholder' => 'Введіть email',
                'column' => 'full',
                'value' => old('email', data_get($model, 'email')),
            ],
            'phone_number' => [
                'type' => 'string',
                'label' => 'Контактний телефон',
                'placeholder' => 'Введіть телефон',
                'column' => 'full',
                'value' => old('phone_number', data_get($model, 'phone_number')),
            ],
            'head_institution' => [
                'type' => 'string',
                'label' => 'Керівник установи',
                'placeholder' => 'Введіть ПІБ',
                'column' => 'full',
                'value' => old('head_institution', data_get($model, 'head_institution')),
            ],
        ];
    }

    public function getDynamicFields(?Data $model = null): array
    {
        return [];
    }
}
