<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Repositories\Concerns\ChecksSlugUniqueness;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Бізнес-правило модулів зі слагом (меню, новини): порожній slug будується з назви й робиться унікальним
 * (`nazva`, `nazva-2`, …), бо сайт шукає запис за slug і другий запис з тим самим slug був би недосяжним.
 *
 * Сервіс реалізує {@see slugExists()} через свій репозиторій з {@see ChecksSlugUniqueness}.
 */
trait GeneratesSlugFromTitle
{
    use SavesUniqueValue;

    /**
     * Найбільша довжина slug, як у правилах валідації форм.
     */
    private const SLUG_MAX_LENGTH = 100;

    /**
     * Найменша довжина slug, як у правилах валідації форм.
     */
    private const SLUG_MIN_LENGTH = 3;

    protected function withSlugFromTitle(array $attributes, ?Model $model = null): array
    {
        if (! empty($attributes['slug'])) {
            return $attributes;
        }

        $base = rtrim(Str::substr(Str::slug($attributes['title']), 0, self::SLUG_MAX_LENGTH - 4), '-');

        // Назва без літер і цифр («!!!») дає порожній slug, і запис був би недосяжним на сайті, а «№ 1» — закороткий
        // для форми: такий slug доповнюється випадковим суфіксом
        if (Str::length($base) < self::SLUG_MIN_LENGTH) {
            $base = ltrim($base.'-'.Str::lower(Str::random(8)), '-');
        }

        $slug = $base;
        $suffix = 2;

        while ($this->slugExists($slug, $model?->getKey())) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        $attributes['slug'] = $slug;

        return $attributes;
    }

    /**
     * Зберігає запис однією транзакцією. Якщо між перевіркою slug і записом його встиг зайняти інший запит, адмін
     * отримує помилку поля форми, а не 500: повторне збереження згенерує наступний вільний slug.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $save
     * @return TResult
     */
    protected function savingUniqueSlug(Closure $save): mixed
    {
        return $this->savingUniqueValue(
            'slug',
            'Цей слаг щойно зайняв інший запис. Збережіть ще раз або вкажіть інший слаг.',
            $save,
        );
    }

    /**
     * Чи зайнятий slug іншим записом модуля (зокрема видаленим).
     */
    abstract protected function slugExists(string $slug, ?int $exceptId): bool;
}
