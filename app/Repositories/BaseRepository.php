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

    public function paginate(?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->query();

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

                    $query->orWhere($column, 'LIKE', "%{$search}%");
                }
            });
        }

        // Дерево меню (nestedset) — у своєму порядку; решта списків — за id, щоб пагінація була стабільною
        if (empty($search) && method_exists($query->getModel(), 'defaultOrder')) {
            $query->defaultOrder();
        } else {
            $query->orderBy('id');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function find(int $id): ?Model
    {
        return $this->query()->find($id);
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
}
