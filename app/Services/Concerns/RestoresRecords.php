<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Repositories\BaseRepository;
use Illuminate\Database\Eloquent\Model;

/**
 * Відновлення видаленого (soft delete) запису: для модулів зі списком «Видалені» в адмінці.
 */
trait RestoresRecords
{
    public function restore(Model $model): void
    {
        $this->repository()->restore($model);
        $this->contentChanged();
    }

    abstract protected function repository(): BaseRepository;

    abstract protected function contentChanged(): void;
}
