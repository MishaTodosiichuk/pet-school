<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\BaseRepository;
use App\Services\Concerns\ClearsPublicContentCache;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Data;

/**
 * Базовий CRUD доменного сервісу: запити робить репозиторій, назовні віддаються лише DTO.
 */
abstract class BaseService
{
    public function __construct(protected BaseRepository $repository) {}

    /**
     * @return class-string<Data>
     */
    abstract protected function dataClass(): string;

    /**
     * Репозиторій модуля для трейтів сервісів (наприклад, SavesWithImages): властивість не можна оголосити в трейті
     * абстрактною, а метод — можна.
     */
    protected function repository(): BaseRepository
    {
        return $this->repository;
    }

    /**
     * Сторінка списку з DTO замість моделей.
     */
    public function index(?string $search = null, int $perPage = 10, bool $onlyTrashed = false): LengthAwarePaginator
    {
        return ($this->dataClass())::collect($this->repository->paginate($search, $perPage, $onlyTrashed));
    }

    public function show(Model $model): Data
    {
        return ($this->dataClass())::from($model);
    }

    public function create(Data $data): Data
    {
        $created = ($this->dataClass())::from($this->repository->create($this->attributes($data)));
        $this->contentChanged();

        return $created;
    }

    public function update(Model $model, Data $data): Data
    {
        $updated = ($this->dataClass())::from($this->repository->update($model, $this->attributes($data, $model)));
        $this->contentChanged();

        return $updated;
    }

    /**
     * Атрибути для збереження з вхідного DTO; модуль перевизначає, коли має бізнес-правила (наприклад, slug із назви).
     * $model — запис, що оновлюється (null при створенні).
     */
    protected function attributes(Data $data, ?Model $model = null): array
    {
        return $data->toArray();
    }

    public function delete(Model $model): void
    {
        $this->repository->delete($model);
        $this->contentChanged();
    }

    /**
     * Викликається після кожної зміни записів модуля. Модулі, які показує сайт, скидають тут його кеш
     * ({@see ClearsPublicContentCache}); решті робити нічого.
     */
    protected function contentChanged(): void {}
}
