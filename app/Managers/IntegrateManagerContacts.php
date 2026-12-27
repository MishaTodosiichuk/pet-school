<?php

declare(strict_types=1);

namespace App\Managers;

use App\Enums\AdminPage;
use App\Enums\FieldColumn;
use App\Enums\FieldType;
use App\Enums\TableColumnType;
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
            'id' => ['label' => 'ID', 'class' => 'text-center', 'type' => TableColumnType::Id],
            'code_edrpou' => ['label' => 'Код', 'class' => ''],
            'address' => ['label' => 'Адреса', 'class' => ''],
            'schedule' => ['label' => 'Розклад', 'class' => ''],
            'email' => ['label' => 'Електронна адреса', 'class' => ''],
        ];
    }

    public function getHelp(AdminPage $page): array
    {
        return match ($page) {
            AdminPage::Index => [
                'Контакти закладу показуються на сторінці сайту «Контакти». Натисніть **«Змінити»**, щоб їх оновити.',
            ],
            default => [
                'Заповніть усі поля й збережіть: зміни **одразу з\'являться на сайті**.',
            ],
        };
    }

    public function getFields(?Data $model = null): array
    {
        return [
            'code_edrpou' => [
                'type' => FieldType::String,
                'label' => 'Код ЄДРПОУ',
                'hint' => 'Код закладу в Єдиному державному реєстрі.',
                'placeholder' => 'Введіть код',
                'column' => FieldColumn::Full,
                'value' => old('code_edrpou', data_get($model, 'code_edrpou')),
            ],
            'zip_code' => [
                'type' => FieldType::String,
                'label' => 'Поштовий індекс',
                'placeholder' => 'Введіть поштовий індекс',
                'column' => FieldColumn::Full,
                'value' => old('zip_code', data_get($model, 'zip_code')),
            ],
            'address' => [
                'type' => FieldType::String,
                'label' => 'Адреса',
                'hint' => 'Повна адреса: область, район, населений пункт, вулиця.',
                'placeholder' => 'Введіть адресу',
                'column' => FieldColumn::Full,
                'value' => old('address', data_get($model, 'address')),
            ],
            'schedule' => [
                'type' => FieldType::String,
                'label' => 'Графік роботи',
                'hint' => 'Наприклад: Пн–Пт, 08:00–17:00.',
                'placeholder' => 'Введіть графік роботи',
                'column' => FieldColumn::Full,
                'value' => old('schedule', data_get($model, 'schedule')),
            ],
            'email' => [
                'type' => FieldType::String,
                'label' => 'E-Mail адреса',
                'hint' => 'Електронна адреса має містити @.',
                'placeholder' => 'Введіть email',
                'column' => FieldColumn::Full,
                'value' => old('email', data_get($model, 'email')),
            ],
            'phone_number' => [
                'type' => FieldType::String,
                'label' => 'Контактний телефон',
                'hint' => 'Разом із кодом: +380…',
                'placeholder' => 'Введіть телефон',
                'column' => FieldColumn::Full,
                'value' => old('phone_number', data_get($model, 'phone_number')),
            ],
            'head_institution' => [
                'type' => FieldType::String,
                'label' => 'Керівник установи',
                'hint' => 'Прізвище, ім\'я та по батькові повністю.',
                'placeholder' => 'Введіть ПІБ',
                'column' => FieldColumn::Full,
                'value' => old('head_institution', data_get($model, 'head_institution')),
            ],
        ];
    }
}
