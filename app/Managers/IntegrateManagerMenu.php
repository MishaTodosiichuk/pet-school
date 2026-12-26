<?php

declare(strict_types=1);

namespace App\Managers;

use App\Data\OptionData;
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
            'id' => ['label' => 'ID', 'class' => 'text-center', 'type' => 'id'],
            'title' => ['label' => 'Назва', 'class' => ''],
            'publish' => ['label' => 'Опублікований', 'class' => 'text-center', 'type' => 'switch'],
        ];
    }

    public function getFields(?Data $model = null): array
    {
        return [
            'title' => [
                'type' => 'string',
                'label' => 'Назва',
                'placeholder' => 'Введіть назву',
                'column' => 'main',
                'value' => old('title', data_get($model, 'title')),
            ],

            'slug' => [
                'type' => 'string',
                'label' => 'Слаг',
                'placeholder' => 'Введіть слаг',
                'column' => 'main',
                'value' => old('slug', data_get($model, 'slug')),
            ],

            'parent_id' => $this->selectField(
                'parent_id',
                'Батьківський елемент',
                data_get($model, 'parent_id'),
                $this->menuService->getParentOptions(data_get($model, 'id'), data_get($model, 'parent_id')),
            ),

            'page_id' => $this->selectField(
                'page_id',
                'Сторінка',
                data_get($model, 'page_id'),
                $this->pageService->getOptions(data_get($model, 'page_id')),
            ),

            'publish' => [
                'type' => 'switch',
                'label' => 'Опублікувати',
                'column' => 'side',
                'value' => old('publish', data_get($model, 'publish')),
            ],
        ];
    }

    protected function getDeleteConfirmation(): string
    {
        return 'Видалити пункт меню? Разом із ним видаляться його дочірні пункти.';
    }

    public function getDynamicFields(?Data $model = null): array
    {
        return [];
    }

    /**
     * Поле select з одним значенням (admin/includes/form/fields/select.blade.php).
     *
     * @param  Collection<int, OptionData>  $options
     */
    private function selectField(string $name, string $label, ?int $value, Collection $options): array
    {
        return [
            'type' => 'select',
            'label' => $label,
            'name' => $name,
            'multiple' => false,
            'column' => 'side',
            'value' => old($name, $value),
            'options' => $options,
        ];
    }
}
