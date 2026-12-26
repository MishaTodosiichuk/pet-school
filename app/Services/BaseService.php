<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\OptionData;
use App\Repositories\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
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
        return ($this->dataClass())::from($this->repository->create($this->attributes($data)));
    }

    public function update(Model $model, Data $data): Data
    {
        return ($this->dataClass())::from($this->repository->update($model, $this->attributes($data, $model)));
    }

    /**
     * Публікує або знімає з публікації запис модуля з колонкою publish.
     */
    public function setPublished(Model $model, bool $publish): void
    {
        $this->repository->update($model, ['publish' => $publish]);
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
    }

    /**
     * Відновлює видалений (soft delete) запис модуля.
     */
    public function restore(Model $model): void
    {
        $this->repository->restore($model);
    }

    /**
     * Опції select, у яких є й поточне значення поля ($currentId), навіть якщо обрати його вже не можна. Без такої опції
     * форма надіслала б порожнє значення, і зв'язок мовчки зник би. З нею валідація відхилить значення, і адмін сам
     * обере інше.
     *
     * @param  Collection<int, OptionData>  $options
     * @return Collection<int, OptionData>
     */
    protected function withUnavailableCurrent(Collection $options, ?int $currentId, string $reason): Collection
    {
        if ($currentId === null || $options->contains('id', $currentId)) {
            return $options;
        }

        $title = $this->repository->findWithTrashed($currentId)?->title ?? 'видалений запис';

        return $options->prepend(new OptionData(id: $currentId, display_name: "{$currentId} | {$title} ({$reason})"));
    }
}
