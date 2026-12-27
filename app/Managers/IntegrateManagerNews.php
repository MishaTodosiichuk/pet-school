<?php

declare(strict_types=1);

namespace App\Managers;

use App\Enums\AdminPage;
use App\Enums\FieldColumn;
use App\Enums\FieldType;
use App\Enums\TableColumnType;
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
            'id' => ['label' => 'ID', 'class' => 'text-center', 'type' => TableColumnType::Id],
            'title' => ['label' => 'Назва', 'class' => ''],
            'description' => ['label' => 'Опис', 'class' => '', 'type' => TableColumnType::Html],
            'publish' => ['label' => 'Опублікований', 'class' => 'text-center', 'type' => TableColumnType::Switch],
        ];
    }

    public function getHelp(AdminPage $page): array
    {
        return match ($page) {
            AdminPage::Index => [
                'Новини на сайті йдуть від найновішої. Дата — це час створення запису.',
                'Перемикач «Опублікований» одразу показує або ховає новину на сайті.',
                'Видалену новину можна повернути зі списку **«Видалені»** разом із фото.',
            ],
            default => [
                'Заповніть назву й опис. В опис можна додати посилання й відео з YouTube або Vimeo.',
                'Фото додавайте в поле **«Галерея»**, а не в опис. **Перше фото** стає обкладинкою новини.',
                'Щоб змінити обкладинку, приберіть фото перед потрібним: нові фото завжди додаються **в кінець**.',
                'Увімкніть **«Опублікувати»** і збережіть. **Без цього новина лишиться чернеткою.**',
            ],
        };
    }

    public function getFields(?Data $model = null): array
    {
        return [
            'title' => [
                'type' => FieldType::String,
                'label' => 'Назва',
                'hint' => 'Заголовок новини на сайті.',
                'placeholder' => 'Введіть назву',
                'column' => FieldColumn::Main,
                'value' => old('title', data_get($model, 'title')),
            ],
            'slug' => [
                'type' => FieldType::String,
                'label' => 'Слаг',
                'hint' => 'Кінець адреси новини: /news/слаг. Літери, цифри, дефіс і підкреслення. **Залиште порожнім** — створиться з назви.',
                'important' => 'після зміни **старі посилання** на новину перестануть працювати.',
                'placeholder' => 'Введіть слаг',
                'column' => FieldColumn::Main,
                'value' => old('slug', data_get($model, 'slug')),
            ],
            'description' => [
                'type' => FieldType::Text,
                'label' => 'Опис',
                'hint' => 'Текст, посилання й відео з YouTube або Vimeo. Початок тексту показується в списку новин.',
                'important' => 'фото сюди **не додаються** — для них є поле «Галерея».',
                'placeholder' => 'Введіть опис',
                'column' => FieldColumn::Main,
                'value' => old('description', data_get($model, 'description')),
            ],
            'publish' => [
                'type' => FieldType::Switch,
                'label' => 'Опублікувати',
                'hint' => '**Вимкнено** — новину бачите лише ви в адмінці.',
                'column' => FieldColumn::Side,
                'value' => old('publish', data_get($model, 'publish')),
            ],
            'images' => $this->imagesField('Галерея', $model, '**Перше фото — обкладинка** новини. Прибране фото видаляється після збереження.'),
        ];
    }
}
