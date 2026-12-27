<?php

declare(strict_types=1);

namespace App\Managers;

use App\Enums\AdminPage;
use App\Enums\FieldColumn;
use App\Enums\FieldType;
use App\Enums\TableColumnType;
use App\Services\Feedback\FeedbackServiceInterface;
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
            'id' => ['label' => 'ID', 'class' => 'text-center', 'type' => TableColumnType::Id],
            'name' => ['label' => 'ПІБ', 'class' => ''],
            'email' => ['label' => 'Електронна адреса', 'class' => ''],
        ];
    }

    public function getHelp(AdminPage $page): array
    {
        return match ($page) {
            AdminPage::Index => [
                'Тут повідомлення з форми на сторінці «Контакти». Нові — зверху.',
                'Видалене повідомлення лежить у списку «Видалені» **'.FeedbackServiceInterface::DELETED_RETENTION_DAYS.' днів**, потім стирається **остаточно**.',
            ],
            default => [
                'Щоб відповісти, напишіть на електронну адресу або зателефонуйте відвідувачу: **з адмінки відповідь не надсилається**.',
            ],
        };
    }

    public function getFields(?Data $model = null): array
    {
        return [
            'name' => [
                'type' => FieldType::String,
                'label' => 'ПІБ',
                'placeholder' => 'Введіть ПІБ',
                'column' => FieldColumn::Full,
                'value' => old('name', data_get($model, 'name')),
            ],
            'email' => [
                'type' => FieldType::String,
                'label' => 'Електронна адреса',
                'placeholder' => 'Введіть електронну адресу',
                'column' => FieldColumn::Full,
                'value' => old('email', data_get($model, 'email')),
            ],
            'phone' => [
                'type' => FieldType::String,
                'label' => 'Телефон',
                'placeholder' => 'Введіть телефон',
                'column' => FieldColumn::Full,
                'value' => old('phone', data_get($model, 'phone')),
            ],
            'message' => [
                'type' => FieldType::String,
                'label' => 'Повідомлення',
                'placeholder' => 'Введіть повідомлення',
                'column' => FieldColumn::Full,
                'value' => old('message', data_get($model, 'message')),
            ],
        ];
    }

    protected function getDeleteConfirmation(): string
    {
        return 'Видалити повідомлення? Його можна буде відновити зі списку «Видалені» протягом '
            .FeedbackServiceInterface::DELETED_RETENTION_DAYS.' днів, потім воно зітреться остаточно.';
    }
}
