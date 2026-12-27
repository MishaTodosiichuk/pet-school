<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * Id пов'язаних записів (блоків, зображень), з якими відкрито форму редагування: приховане поле зі списком через кому.
 * Видаляються лише ці записи: додане тим часом в іншій вкладці чи іншим адміном форма не показувала, тож прибрати його
 * адмін не міг. Немає поля — нічого не видаляється.
 */
trait ReadsLoadedIds
{
    /**
     * @return list<string>
     */
    protected function loadedIdsRules(): array
    {
        return ['nullable', 'string', 'regex:/^\d+(,\d+)*$/'];
    }

    /**
     * @return list<int>
     */
    public function loadedIds(string $field): array
    {
        $ids = $this->validated($field);

        return $ids === null ? [] : array_map(intval(...), explode(',', $ids));
    }
}
