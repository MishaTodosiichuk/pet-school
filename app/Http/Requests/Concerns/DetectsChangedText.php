<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * Чи змінив адмін текст редактора відносно збереженого. Обмеження, додані пізніше за контент (довжина, заборона
 * <img>), перевіряються лише для нового й зміненого тексту: інакше запис зі старим текстом не вдалося б зберегти,
 * навіть не торкаючись цього тексту.
 */
trait DetectsChangedText
{
    protected function textChanged(mixed $submitted, ?string $saved): bool
    {
        // Не рядок відхилить правило string, а обмеження перевіряються як для нового тексту
        if ($submitted !== null && ! is_string($submitted)) {
            return true;
        }

        // Браузер надсилає переноси рядків textarea як \r\n, а в базі вони можуть бути \n
        return str_replace("\r\n", "\n", (string) $submitted) !== str_replace("\r\n", "\n", (string) $saved);
    }
}
