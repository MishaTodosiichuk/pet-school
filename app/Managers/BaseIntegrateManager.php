<?php

declare(strict_types=1);

namespace App\Managers;

use App\Enums\AdminPage;
use App\Enums\FieldColumn;
use App\Enums\FieldType;
use App\Enums\FormAction;
use App\Enums\TableColumnType;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelData\Data;

abstract class BaseIntegrateManager
{
    abstract public function getModuleName(): string;

    abstract public function getModuleTitle(): string;

    abstract public function getModuleIcon(): string;

    protected function getTableColumns(): array
    {
        return [
            'id' => ['label' => 'ID', 'class' => 'text-center', 'type' => TableColumnType::Id],
            'title' => ['label' => 'Назва', 'class' => ''],
        ];
    }

    protected function getRoutes(string $module): array
    {
        $getRoute = function ($action) use ($module) {
            $name = "admin.{$module}.{$action}";

            return Route::has($name) ? $name : null;
        };
        $routes = [
            'index' => Route::has("admin.{$module}.index") ? route("admin.{$module}.index") : null,
            'create' => Route::has("admin.{$module}.create") ? route("admin.{$module}.create") : null,
            'show' => $getRoute('show'),
            'edit' => $getRoute('edit'),
            'destroy' => $getRoute('destroy'),
            'restore' => $getRoute('restore'),
            'publish' => Route::has("admin.{$module}.publish") ? route("admin.{$module}.publish", [':id']) : null,
        ];

        return array_filter($routes);
    }

    /**
     * Кроки для картки «Як це працює» на сторінці модуля (admin/includes/help.blade.php).
     *
     * @return list<string>
     */
    abstract public function getHelp(AdminPage $page): array;

    abstract public function getFields(?Data $model = null): array;

    /**
     * Поля динамічного блоку форми. Модуль без динамічних блоків метод не перевизначає.
     */
    public function getDynamicFields(?Data $model = null): array
    {
        return [];
    }

    /**
     * Поле галереї (admin/includes/form/fields/images.blade.php): уже прив'язані зображення з DTO запису
     * (властивість images — колекція ImageData) і завантаження нових.
     */
    protected function imagesField(string $label, ?Data $model, string $hint): array
    {
        $images = data_get($model, 'images');

        $field = [
            'type' => FieldType::Images,
            'label' => $label,
            'hint' => $hint,
            'name' => 'images[]',
            'multiple' => true,
            'column' => FieldColumn::Main,
            'maxImageKilobytes' => ImageServiceInterface::MAX_UPLOAD_KILOBYTES,
            'maxImagePixels' => ImageServiceInterface::MAX_UPLOAD_PIXELS,
            // Файли понад max_file_uploads PHP відкидає мовчки, тож поле не дозволяє вибрати більше
            'maxUploads' => min(ImageServiceInterface::MAX_UPLOADS, (int) ini_get('max_file_uploads')),
            'value' => old('images', $images instanceof Collection ? $images->pluck('id')->all() : []),
            'loadedIds' => $this->loadedIds('loaded_images', $images),
        ];

        if ($images instanceof Collection) {
            // Після помилки валідації показуємо лише ті зображення, які адмін лишив у формі: прибрані не повертаються.
            // Якщо прибрано всі, ключа images у запиті немає, тож old('images') дає порожній список.
            if (session()->hasOldInput()) {
                $keptIds = array_map('intval', (array) old('images', []));
                $images = $images->filter(fn ($image) => in_array($image->id, $keptIds, true))->values();
            }

            $field['images'] = $images
                ->map(fn ($image) => ['id' => $image->id, 'url' => $image->thumb_small_url ?? $image->url, 'alt' => $image->alt])
                ->all();
        }

        return $field;
    }

    /**
     * Id записів, з якими форму відкрито, для прихованого поля (App\Http\Requests\Concerns\ReadsLoadedIds). Після
     * помилки валідації — початкові, з old(): додане тим часом форма не показує, тож воно не має стати «прибраним».
     */
    private function loadedIds(string $name, mixed $saved): ?string
    {
        return $this->scalarOrNull(old($name, session()->hasOldInput() ? null : collect($saved)->pluck('id')->implode(',')));
    }

    /**
     * Значення для поля форми. Масив замість рядка (підроблений запит) валідація відхиляє, але після повернення на форму
     * його віддає old(), а вивести масив Blade не може.
     */
    private function scalarOrNull(mixed $value): mixed
    {
        return is_array($value) ? null : $value;
    }

    public function getDynamicRelation(): ?string
    {
        return null;
    }

    /**
     * Ім'я масиву динамічних блоків у запиті форми.
     */
    public function getDynamicName(): string
    {
        return 'blocks';
    }

    /**
     * Блоки, які форма показує (admin/includes/form/form.blade.php), з уже заповненими полями. Після помилки валідації —
     * лише з old(), навіть порожні: якщо адмін прибрав усі блоки, ключа в запиті немає, і без цієї перевірки блоки
     * поверталися б із запису. Ключі зберігаються: індекси з «дірками» мають збігатися з ключами помилок. Інакше —
     * блоки з DTO запису (колекція вже впорядкована за sort_order).
     *
     * @return Collection<int|string, array{id: mixed, fields: array<string, array<string, mixed>>}>
     */
    protected function getDynamicItems(?Data $model): Collection
    {
        $fields = $this->getDynamicFields($model);

        if ($fields === []) {
            return collect();
        }

        $relation = $this->getDynamicRelation();
        $saved = $relation !== null && $model !== null ? collect(data_get($model, $relation)) : collect();

        $items = session()->hasOldInput()
            ? collect(old($this->getDynamicName(), []))->map(fn (mixed $input) => $this->oldDynamicItem($fields, $input, $saved))
            : $saved->map(fn (Data $block) => $this->dynamicItem($fields, $block));

        // Порожня форма показує один порожній блок; незаповненим сервіс його не зберігає
        return $items->isEmpty() ? collect([$this->dynamicItem($fields)]) : $items;
    }

    /**
     * Блок із запису або новий порожній ($block — null) зі значеннями полів за замовчуванням.
     *
     * @param  array<string, array<string, mixed>>  $fields
     * @return array{id: mixed, fields: array<string, array<string, mixed>>}
     */
    private function dynamicItem(array $fields, ?Data $block = null): array
    {
        return [
            // З id сервіс оновлює блок на місці, а не створює новий
            'id' => data_get($block, 'id'),
            'fields' => Arr::map($fields, fn (array $field, string $name) => [
                ...$field,
                'value' => data_get($block, $name) ?? $field['value'] ?? null,
            ]),
        ];
    }

    /**
     * Блок, введений у форму до помилки валідації. Файли не потрапляють в old(), тож поточний файл наявного блоку
     * береться зі збереженого: інакше посилання «Поточний файл» зникало б.
     *
     * @param  array<string, array<string, mixed>>  $fields
     * @param  Collection<int, Data>  $saved
     * @return array{id: mixed, fields: array<string, array<string, mixed>>}
     */
    private function oldDynamicItem(array $fields, mixed $input, Collection $saved): array
    {
        $input = is_array($input) ? $input : [];
        $id = $this->scalarOrNull($input['id'] ?? null);
        $item = $this->dynamicItem($fields, $id === null ? null : $saved->firstWhere('id', (int) $id));

        return [
            'id' => $id,
            'fields' => Arr::map($item['fields'], fn (array $field, string $name) => [
                ...$field,
                'value' => array_key_exists($name, $input) ? $this->scalarOrNull($input[$name]) : $field['value'],
            ]),
        ];
    }

    public function getBreadcrumbs(AdminPage $page = AdminPage::Index, ?Data $model = null): array
    {
        $module = $this->getModuleName();
        $moduleTitle = $this->getModuleTitle();

        $breadcrumbs = [
            [
                'title' => 'Головна',
                'link' => route('admin.home'),
                'active' => false,
            ],
        ];

        if ($page === AdminPage::Index) {
            $breadcrumbs[] = [
                'title' => $moduleTitle,
                'link' => '#',
                'active' => true,
            ];
        } else {
            $breadcrumbs[] = [
                'title' => $moduleTitle,
                'link' => route("admin.{$module}.index"),
                'active' => false,
            ];
        }

        if ($page === AdminPage::Create) {
            $breadcrumbs[] = [
                'title' => 'Створення',
                'link' => '#',
                'active' => true,
            ];
        }

        if ($page === AdminPage::Edit) {
            $breadcrumbs[] = [
                'title' => data_get($model, 'title'),
                'link' => '#',
                'active' => true,
            ];
        }
        if ($page === AdminPage::Show) {
            $breadcrumbs[] = [
                'title' => data_get($model, 'id'),
                'link' => '#',
                'active' => true,
            ];
        }

        return $breadcrumbs;
    }

    public function getFormActions(): array
    {
        $module = $this->getModuleName();

        return array_filter([
            FormAction::Save->value => [
                'label' => 'Зберегти',
                'value' => FormAction::Save->value,
            ],
            FormAction::SaveAndClose->value => [
                'label' => 'Зберегти та закрити',
                'value' => FormAction::SaveAndClose->value,
            ],
            // Модуль без створення (наприклад, контакти) не отримує кнопку «Зберегти та створити новий».
            FormAction::SaveAndNew->value => Route::has("admin.{$module}.create") ? [
                'label' => 'Зберегти та створити новий',
                'value' => FormAction::SaveAndNew->value,
            ] : null,
            FormAction::Close->value => [
                'label' => 'Закрити',
                'value' => FormAction::Close->value,
                'link' => route("admin.{$module}.index"),
            ],
        ]);
    }

    /**
     * @param  AdminPage  $page  сторінка форми: створення, редагування чи перегляд
     */
    public function getFormConfig(AdminPage $page = AdminPage::Create, ?Data $model = null): array
    {
        $module = $this->getModuleName();

        if ($page === AdminPage::Create) {
            $routeName = "admin.{$module}.store";
            $action = Route::has($routeName) ? route($routeName) : null;
        } else {
            $routeName = "admin.{$module}.update";
            $action = Route::has($routeName) ? route($routeName, data_get($model, 'id')) : null;
        }

        return [
            'action' => $action,
            'method' => $page === AdminPage::Edit ? 'patch' : 'post',
            'maxRequestBytes' => $this->maxRequestBytes(),
            'maxRequestFiles' => (int) ini_get('max_file_uploads'),
            'maxRequestFields' => (int) ini_get('max_input_vars'),
            'actions' => $this->getFormActions(),
            'help' => $this->getHelp($page),
            // Список id — законне значення лише для поля зображень
            'fields' => Arr::map($this->getFields($model), fn (array $field) => $field['type'] === FieldType::Images
                ? $field
                : [...$field, 'value' => $this->scalarOrNull($field['value'] ?? null)]),
            'dynamicFields' => $this->getDynamicFields($model),
            'dynamicName' => $this->getDynamicName(),
            'dynamicItems' => $this->getDynamicItems($model),
            'dynamicLoadedIds' => $this->loadedIds('loaded_'.$this->getDynamicName(), data_get($model, $this->getDynamicRelation() ?? '')),
        ];
    }

    /**
     * Найбільший розмір запиту, який прийме PHP (0 — без обмеження). Більший він відкидає цілком, ще до валідації, і
     * введене у форму втрачається, тож форма перевіряє розмір до відправки (public/js/admin.js).
     */
    private function maxRequestBytes(): int
    {
        return ini_parse_quantity((string) ini_get('post_max_size'));
    }

    /**
     * Список видалених записів дає лише відновлення, звичайний — решту дій.
     *
     * @param  bool  $trashed  список видалених записів (для модулів із маршрутом restore)
     */
    public function getTableConfig(bool $trashed = false): array
    {
        $module = $this->getModuleName();
        $routes = $this->getRoutes($module);

        return [
            'columns' => $this->getTableColumns(),
            'routes' => $trashed ? Arr::only($routes, ['restore']) : Arr::except($routes, ['restore']),
            'search' => [
                'action' => route("admin.{$module}.index"),
            ],
            'trashed' => $trashed,
            'canRestore' => isset($routes['restore']),
            'help' => $this->getHelp(AdminPage::Index),
            'deleteConfirmation' => $this->getDeleteConfirmation(),
        ];
    }

    /**
     * Запитання перед видаленням запису зі списку.
     */
    protected function getDeleteConfirmation(): string
    {
        return 'Ви впевнені?';
    }

    public function getNavigationConfig(): array
    {
        $module = $this->getModuleName();

        return [
            'title' => $this->getModuleTitle(),
            'link' => route("admin.{$module}.index"),
            'icon' => $this->getModuleIcon(),
            'route_name' => "admin.{$module}.*",
        ];
    }
}
