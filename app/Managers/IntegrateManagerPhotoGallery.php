<?php

declare(strict_types=1);

namespace App\Managers;

use App\Enums\AdminPage;
use App\Enums\FieldColumn;
use App\Enums\FieldType;
use App\Enums\GalleryKey;
use App\Enums\TableColumnType;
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
            'id' => ['label' => 'ID', 'class' => 'text-center', 'type' => TableColumnType::Id],
            'title' => ['label' => 'Назва', 'class' => ''],
            'key' => ['label' => 'Ключ', 'class' => ''],
            'publish' => ['label' => 'Опублікований', 'class' => 'text-center', 'type' => TableColumnType::Switch],
        ];
    }

    public function getHelp(AdminPage $page): array
    {
        return [
            'Сайт показує **дві галереї**, які впізнає за ключем: **«'.GalleryKey::MainSlider->value.'»** — слайдер на головній, **«'.GalleryKey::PageGallery->value.'»** — сторінка «Фотогалерея».',
            'Щоб додати фото на сайт, відкрийте одну з цих галерей і виберіть файли в полі **«Галерея»**. З інших опублікованих галерей сайт бере лише випадкові фото для добірки на головній.',
            'Щоб прибрати фото, натисніть **«×»** на ньому й **збережіть форму**.',
            'Якщо галерею зняти з публікації, її фото **зникнуть із сайту**.',
        ];
    }

    public function getFields(?Data $model = null): array
    {
        return [
            'title' => [
                'type' => FieldType::String,
                'label' => 'Назва',
                'hint' => 'Лише для вас: на сайті назва не показується, але стає описом фото для екранних читалок.',
                'placeholder' => 'Введіть назву',
                'column' => FieldColumn::Main,
                'value' => old('title', data_get($model, 'title')),
            ],
            'key' => [
                'type' => FieldType::String,
                'label' => 'Ключ',
                'hint' => 'За ключем сайт упізнає, де показати галерею.',
                'important' => '**не змінюйте** ключ галерей «'.GalleryKey::MainSlider->value.'» і «'.GalleryKey::PageGallery->value.'»: сайт перестане їх показувати.',
                'placeholder' => 'Введіть ключ',
                'column' => FieldColumn::Side,
                'value' => old('key', data_get($model, 'key')),
            ],
            'publish' => [
                'type' => FieldType::Switch,
                'label' => 'Опублікувати',
                'hint' => '**Вимкнено** — фото цієї галереї на сайті не видно.',
                'column' => FieldColumn::Side,
                'value' => old('publish', data_get($model, 'publish')),
            ],
            'images' => $this->imagesField('Галерея', $model, 'На сайті фото йдуть у тому порядку, що й тут; нові додаються в кінець.'),
        ];
    }
}
