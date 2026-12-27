<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Repositories\BaseRepository;
use Illuminate\Database\Eloquent\Model;

/**
 * Публікація й зняття з публікації запису: для модулів з колонкою publish.
 */
trait PublishesRecords
{
    public function setPublished(Model $model, bool $publish): void
    {
        $this->repository()->update($model, ['publish' => $publish]);
        $this->contentChanged();
    }

    abstract protected function repository(): BaseRepository;

    abstract protected function contentChanged(): void;
}
