<?php

declare(strict_types=1);

namespace App\Managers;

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
                'placeholder' => 'Введіть ПІБ',
                'column' => 'full',
                'value' => old('name', data_get($model, 'name')),
            ],
            'email' => [
                'type' => 'string',
                'label' => 'Електронна адреса',
                'placeholder' => 'Введіть електронну адресу',
                'column' => 'full',
                'value' => old('email', data_get($model, 'email')),
            ],
            'phone' => [
                'type' => 'string',
                'label' => 'Телефон',
                'placeholder' => 'Введіть телефон',
                'column' => 'full',
                'value' => old('phone', data_get($model, 'phone')),
            ],
            'message' => [
                'type' => 'string',
                'label' => 'Повідомлення',
                'placeholder' => 'Введіть повідомлення',
                'column' => 'full',
                'value' => old('message', data_get($model, 'message')),
            ],
        ];
    }

    protected function getDeleteConfirmation(): string
    {
        return 'Видалити повідомлення? Його можна буде відновити зі списку «Видалені» протягом '
            .FeedbackServiceInterface::DELETED_RETENTION_DAYS.' днів, потім воно зітреться остаточно.';
    }

    public function getDynamicFields(?Data $model = null): array
    {
        return [];
    }
}
