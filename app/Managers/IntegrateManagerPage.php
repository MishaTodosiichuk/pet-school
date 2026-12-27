<?php

declare(strict_types=1);

namespace App\Managers;

use App\Enums\AdminPage;
use App\Enums\DocumentExtension;
use App\Enums\FieldColumn;
use App\Enums\FieldType;
use App\Enums\TableColumnType;
use App\Services\Image\ImageServiceInterface;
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

    protected function getTableColumns(): array
    {
        return [
            ...parent::getTableColumns(),
            'menu_title' => ['label' => 'Пункт меню', 'type' => TableColumnType::MenuItem],
        ];
    }

    /**
     * Видаленої сторінки на сайті немає незалежно від меню, тож у списку видалених колонка «Пункт меню» зайва.
     */
    public function getTableConfig(bool $trashed = false): array
    {
        $config = parent::getTableConfig($trashed);

        if ($trashed) {
            unset($config['columns']['menu_title']);
        }

        return $config;
    }

    public function getHelp(AdminPage $page): array
    {
        return match ($page) {
            AdminPage::Index => [
                'Тут вміст інформаційних сторінок сайту. Новій сторінці потрібен пункт у розділі «Меню»: **без нього її на сайті не видно**. Що з пунктом, показує колонка **«Пункт меню»**.',
                '**«Приховано в меню»** — пункт або його розділ не опубліковано чи в пункту є дочірні: тоді він лише розгортає їхній список.',
                'Видалену сторінку можна повернути зі списку **«Видалені»** разом із блоками, фото й документами.',
            ],
            default => [
                'Сторінка складається з **блоків**. Кнопка **«+»** додає блок у кінець, **кошик** — прибирає (після збереження — **остаточно**).',
                'Один блок на сайті показується повністю, а кілька — списком, де кожен блок розгортається.',
                '**Фото** в текст додавайте кнопкою **«Картинка»** в редакторі, перетягуванням або вставленням із буфера: JPG, PNG або WebP. Велике фото зменшиться саме. **Натисніть на фото** в тексті, щоб змінити розмір, прибрати його чи додати **опис** для людей з вадами зору.',
                '**Документ** (PDF, Word, Excel) додавайте в поле **«Файл»**: **один на блок**. Для кількох документів створіть кілька блоків. PDF відвідувач побачить просто на сторінці.',
                '**Після збереження** створіть у розділі **«Меню»** пункт і виберіть у ньому цю сторінку, інакше її не буде видно на сайті.',
            ],
        };
    }

    public function getFields(?Data $model = null): array
    {
        return [
            'title' => [
                'type' => FieldType::String,
                'label' => 'Назва',
                'hint' => 'Для вас: за нею сторінку вибирають у пункті меню. Заголовок на сайті — це назва пункту меню.',
                'important' => 'сторінки **не видно на сайті**, доки в розділі «Меню» немає опублікованого пункту з нею.',
                'placeholder' => 'Введіть назву',
                'column' => FieldColumn::Full,
                'value' => old('title', data_get($model, 'title')),
            ],
        ];
    }

    public function getDynamicFields(?Data $model = null): array
    {
        return [
            'title' => [
                'type' => FieldType::String,
                'label' => 'Назва',
                'hint' => 'Заголовок блоку на сайті. Якщо блоків кілька, **назва потрібна кожному**.',
                'placeholder' => 'Введіть назву',
                'column' => FieldColumn::Main,
                'value' => null,
            ],

            'text' => [
                'type' => FieldType::Text,
                'label' => 'Опис',
                'hint' => 'Текст, **фото** (JPG, PNG або WebP) і **відео** з YouTube або Vimeo. Фото додає кнопка «Картинка».',
                'placeholder' => 'Введіть опис',
                // Лише тут: у редакторі без адреси завантаження фото додати не можна (public/js/admin.js)
                'imageUploadUrl' => route('admin.page.images.store'),
                'maxImageKilobytes' => ImageServiceInterface::MAX_UPLOAD_KILOBYTES,
                'maxImagePixels' => ImageServiceInterface::MAX_UPLOAD_PIXELS,
                'column' => FieldColumn::Main,
                'value' => null,
            ],

            'file' => [
                'type' => FieldType::Documents,
                'label' => 'Файл',
                'hint' => 'Щоб додати ще один документ, створіть новий блок кнопкою «+».',
                'important' => 'у блоці може бути **лише один файл**: новий замінить поточний.',
                'placeholder' => 'Оберіть файл',
                'extensions' => DocumentExtension::values(),
                'maxKilobytes' => PageServiceInterface::BLOCK_FILE_MAX_KILOBYTES,
                'column' => FieldColumn::Main,
                'value' => null,
            ],

            'publish' => [
                'type' => FieldType::Switch,
                'label' => 'Опублікувати',
                'hint' => '**Вимкнено** — блок бачите лише ви в адмінці.',
                'column' => FieldColumn::Side,
                'value' => true,
            ],
        ];
    }

    public function getDynamicRelation(): ?string
    {
        return 'blocks';
    }
}
