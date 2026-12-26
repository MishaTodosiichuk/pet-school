<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Data\OptionData;
use App\Repositories\BaseRepository;
use Illuminate\Support\Collection;

/**
 * Опції select для модулів, запис яких можна вибрати в чужій формі (сторінка чи батько пункту меню).
 */
trait KeepsUnavailableOption
{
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

        $title = $this->repository()->findWithTrashed($currentId)?->title ?? 'видалений запис';

        return $options->prepend(new OptionData(id: $currentId, display_name: "{$currentId} | {$title} ({$reason})"));
    }

    abstract protected function repository(): BaseRepository;
}
