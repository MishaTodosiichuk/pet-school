<?php

declare(strict_types=1);

namespace App\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Єдине місце прямої роботи з Eloquent. Сервіси звертаються до моделей лише через репозиторії.
 */
abstract class BaseRepository
{
    /**
     * @return class-string<Model>
     */
    abstract protected function modelClass(): string;

    /**
     * Колонки, за якими шукає адмінський пошук.
     *
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return ['id'];
    }

    protected function query(): Builder
    {
        return ($this->modelClass())::query();
    }

    /**
     * Сторінка адмінського списку. $onlyTrashed — лише видалені (soft delete) записи, для моделей з SoftDeletes.
     */
    public function paginate(?string $search = null, int $perPage = 10, bool $onlyTrashed = false): LengthAwarePaginator
    {
        $query = $this->listQuery();

        if ($onlyTrashed) {
            $query->onlyTrashed();
        }

        if (! empty($search)) {
            $query->where(function (Builder $query) use ($search) {
                foreach ($this->searchableColumns() as $column) {
                    // id — ціле число: шукаємо точний збіг і лише за числовим запитом (LIKE по integer не переноситься між СУБД)
                    if ($column === 'id') {
                        if (ctype_digit($search)) {
                            $query->orWhere('id', (int) $search);
                        }

                        continue;
                    }

                    // % і _ у запиті — звичайні символи, а не шаблони LIKE. Символ екранування «!», бо ESCAPE '!'
                    // однаково працює в MySQL, SQLite і PostgreSQL (зі зворотною косою рискою — ні).
                    $query->orWhereRaw(
                        $query->getGrammar()->wrap($column)." LIKE ? ESCAPE '!'",
                        ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%'],
                    );
                }
            });
        }

        if (empty($search)) {
            $this->applyListOrder($query);
        } else {
            $query->orderByDesc('id');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Запит адмінського списку; модуль, якому в списку потрібні зв'язки, перевизначає метод.
     */
    protected function listQuery(): Builder
    {
        return $this->query();
    }

    /**
     * Порядок адмінського списку без пошуку: новіші зверху, за id, щоб пагінація була стабільною. Модуль зі своїм
     * порядком (дерево меню) перевизначає метод.
     */
    protected function applyListOrder(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    public function find(int $id): ?Model
    {
        return $this->query()->find($id);
    }

    /**
     * Запис за id разом із видаленими (для моделей з SoftDeletes); null — такого немає.
     */
    public function findWithTrashed(int $id): ?Model
    {
        return $this->query()->withTrashed()->find($id);
    }

    /**
     * @param  list<string>  $columns
     */
    public function all(array $columns = ['*']): Collection
    {
        return $this->query()->get($columns);
    }

    public function create(array $attributes): Model
    {
        return $this->query()->create($attributes);
    }

    public function update(Model $model, array $attributes): Model
    {
        $model->update($attributes);

        return $model->fresh();
    }

    public function delete(Model $model): void
    {
        $model->delete();
    }

    /**
     * Повертає видалений (soft delete) запис.
     */
    public function restore(Model $model): void
    {
        $model->restore();
    }
}
