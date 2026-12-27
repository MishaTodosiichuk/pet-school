<?php

declare(strict_types=1);

namespace App\Managers;

use App\Data\OptionData;
use App\Enums\AdminPage;
use App\Enums\FieldColumn;
use App\Enums\FieldType;
use App\Enums\TableColumnType;
use App\Services\Menu\MenuServiceInterface;
use App\Services\Page\PageServiceInterface;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

class IntegrateManagerMenu extends BaseIntegrateManager
{
    public function __construct(
        private readonly MenuServiceInterface $menuService,
        private readonly PageServiceInterface $pageService,
    ) {}

    public function getModuleName(): string
    {
        return 'menus';
    }

    public function getModuleTitle(): string
    {
        return 'Меню';
    }

    public function getModuleIcon(): string
    {
        return 'fas fa-bars';
    }

    protected function getTableColumns(): array
    {
        return [
            'id' => ['label' => 'ID', 'class' => 'text-center', 'type' => TableColumnType::Id],
            'title' => ['label' => 'Назва', 'class' => ''],
            'publish' => ['label' => 'Опублікований', 'class' => 'text-center', 'type' => TableColumnType::Switch],
        ];
    }

    public function getHelp(AdminPage $page): array
    {
        return match ($page) {
            AdminPage::Index => [
                'Тут пункти бічного меню сайту. Дочірні стоять одразу під батьківським, їхній ID починається з «_».',
                'Перемикач «Опублікований» одразу показує або ховає пункт на сайті. Разом із батьківським пунктом **ховаються й дочірні**.',
                'Видалення прибирає пункт **разом із дочірніми**. Повернути їх можна зі списку **«Видалені»**.',
            ],
            default => [
                'Пункт меню відкриває інформаційну сторінку: **спершу** створіть її в розділі **«Інформація на сторінках»**, а тут виберіть у полі **«Сторінка»**.',
                'Меню має **два рівні**. Щоб пункт був усередині іншого, виберіть «Батьківський елемент».',
                'Пункт, у якого є дочірні, на сайті лише розгортає їхній список: **власну сторінку відвідувач через нього не відкриє**.',
                'Увімкніть **«Опублікувати»** і збережіть — пункт з\'явиться на сайті.',
            ],
        };
    }

    public function getFields(?Data $model = null): array
    {
        return [
            'title' => [
                'type' => FieldType::String,
                'label' => 'Назва',
                'hint' => 'Так пункт називається в меню сайту, і це заголовок його сторінки.',
                'placeholder' => 'Введіть назву',
                'column' => FieldColumn::Main,
                'value' => old('title', data_get($model, 'title')),
            ],

            'slug' => [
                'type' => FieldType::String,
                'label' => 'Слаг',
                'hint' => 'Кінець адреси сторінки: /page/слаг. Літери, цифри, дефіс і підкреслення. **Залиште порожнім** — створиться з назви.',
                'important' => 'після зміни **старі посилання** на сторінку перестануть працювати.',
                'placeholder' => 'Введіть слаг',
                'column' => FieldColumn::Main,
                'value' => old('slug', data_get($model, 'slug')),
            ],

            'parent_id' => $this->selectField(
                'parent_id',
                'Батьківський елемент',
                '**Залиште порожнім** для пункту верхнього рівня. Вибрати можна лише пункт верхнього рівня.',
                data_get($model, 'parent_id'),
                $this->menuService->getParentOptions(data_get($model, 'id'), data_get($model, 'parent_id')),
            ),

            'page_id' => $this->selectField(
                'page_id',
                'Сторінка',
                'Сторінка, яку відкриває пункт. **Без неї** відвідувач побачить повідомлення, що даних немає.',
                data_get($model, 'page_id'),
                $this->pageService->getOptions(data_get($model, 'page_id')),
            ),

            'publish' => [
                'type' => FieldType::Switch,
                'label' => 'Опублікувати',
                'hint' => '**Вимкнено** — пункт бачите лише ви в адмінці.',
                'column' => FieldColumn::Side,
                'value' => old('publish', data_get($model, 'publish')),
            ],
        ];
    }

    protected function getDeleteConfirmation(): string
    {
        return 'Видалити пункт меню? Разом із ним видаляться його дочірні пункти.';
    }

    /**
     * Поле select з одним значенням (admin/includes/form/fields/select.blade.php).
     *
     * @param  Collection<int, OptionData>  $options
     */
    private function selectField(string $name, string $label, string $hint, ?int $value, Collection $options): array
    {
        return [
            'type' => FieldType::Select,
            'label' => $label,
            'hint' => $hint,
            'name' => $name,
            'multiple' => false,
            'column' => FieldColumn::Side,
            'value' => old($name, $value),
            'options' => $options,
        ];
    }
}
