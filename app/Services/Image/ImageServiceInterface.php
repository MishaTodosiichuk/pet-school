<?php

declare(strict_types=1);

namespace App\Services\Image;

use App\Data\ImageData;
use App\Models\News;
use App\Models\PhotoGallery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

interface ImageServiceInterface
{
    /**
     * Найбільша площа завантаженого зображення в пікселях (16 Мп — із запасом на фото з телефона, 4080 × 3060). Файл
     * обмежено й за вагою, але великий однотонний PNG важить мало, а розпакований у GD займає 4 байти на піксель.
     *
     * 16 Мп — це ≈ 61 МіБ на копію, а поворот за EXIF тримає три копії водночас (≈ 183 МіБ). Із системною libgd ця
     * пам'ять не входить у memory_limit; якщо PHP зібрано з вбудованою (php -i: «bundled»), потрібен memory_limit
     * від 256M.
     */
    public const MAX_UPLOAD_PIXELS = 16_000_000;

    /**
     * Скільки файлів приймає одне збереження. Не більше за стандартний max_file_uploads у PHP: решту він відкидає
     * мовчки, до валідації.
     */
    public const MAX_UPLOADS = 20;

    /**
     * Випадкові зображення опублікованих новин і галерей для блоку фото на сайті.
     *
     * @return Collection<int, ImageData>
     */
    public function getRandomImages(int $limit = 10): Collection;

    /**
     * Лишає за власником вибрані наявні зображення, зберігає нові файли й прив'язує їх до нього.
     * Зображення з $loadedImageIds (з ними форму відкрили), яких немає в $keptImageIds, від власника відв'язуються, а
     * додані тим часом в іншій вкладці чи іншим адміном лишаються. Ті з відв'язаних, що більше ніде не використовуються,
     * видаляються разом із файлом (файл — після коміту транзакції). Виклик атомарний сам по собі (власна транзакція,
     * у транзакції викликача — savepoint). Якщо падає він сам або згодом транзакція викликача, записи відкочуються, а
     * збережені файли прибираються.
     *
     * @param  list<int|string>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     * @param  list<int>  $loadedImageIds
     *
     * @throws ValidationException файл пройшов валідацію, але його не вдалося розпакувати (анімований WebP, обрізаний PNG)
     */
    public function syncImages(News|PhotoGallery $owner, array $keptImageIds, array $uploads, array $loadedImageIds = []): void;

    /**
     * Оновлює опис (alt) зображень після перейменування власника: під час завантаження опис береться з назви, а окремого
     * поля для нього в адмінці немає. Опис, який зі старою назвою не збігається, не змінюється.
     */
    public function updateAltAfterRename(News|PhotoGallery $owner, string $previousTitle): void;

    /**
     * Створює зменшені копії й записує розміри для завантажених раніше зображень, яким бракує хоча б однієї копії
     * чи її ширини.
     * Повторний запуск обробляє лише ті, що лишилися. Помилка на окремому зображенні звітується (report), не
     * зупиняє обробку решти й позначає зображення (thumbs_failed_at): далі воно пропускається, доки не передано
     * $retryFailed.
     *
     * @return int кількість оброблених зображень
     */
    public function optimizeStoredImages(bool $retryFailed = false): int;

    /**
     * Прибирає метадані (зокрема координати зйомки) з раніше завантажених оригіналів: перезаписує лише файли, де вони
     * є, тож повторний запуск безпечний. Нові зображення очищаються під час завантаження. Помилка на окремому
     * зображенні звітується (report) і не зупиняє обробку решти.
     *
     * @return int кількість очищених зображень
     */
    public function stripStoredMetadata(): int;
}
