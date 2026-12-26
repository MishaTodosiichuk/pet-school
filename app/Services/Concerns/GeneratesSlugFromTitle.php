<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Repositories\Concerns\ChecksSlugUniqueness;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Бізнес-правило модулів зі слагом (меню, новини): порожній slug будується з назви й робиться унікальним
 * (`nazva`, `nazva-2`, …), бо сайт шукає запис за slug і другий запис з тим самим slug був би недосяжним.
 *
 * Сервіс реалізує {@see slugExists()} через свій репозиторій з {@see ChecksSlugUniqueness}.
 */
trait GeneratesSlugFromTitle
{
    /**
     * Найбільша довжина slug, як у правилах валідації форм.
     */
    private const SLUG_MAX_LENGTH = 100;

    protected function withSlugFromTitle(array $attributes, ?Model $model = null): array
    {
        if (! empty($attributes['slug'])) {
            return $attributes;
        }

        $base = rtrim(Str::substr(Str::slug($attributes['title']), 0, self::SLUG_MAX_LENGTH - 4), '-');

        // Назва без літер і цифр («!!!») дає порожній slug, і запис був би недосяжним на сайті
        if ($base === '') {
            $base = Str::lower(Str::random(8));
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
        try {
            return DB::transaction($save);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'slug' => 'Цей слаг щойно зайняв інший запис. Збережіть ще раз або вкажіть інший слаг.',
            ]);
        }
    }

    /**
     * Чи зайнятий slug іншим записом модуля (зокрема видаленим).
     */
    abstract protected function slugExists(string $slug, ?int $exceptId): bool;
}
