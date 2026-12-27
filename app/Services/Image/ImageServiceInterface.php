<?php

declare(strict_types=1);

namespace App\Services\Image;

use App\Data\ImageData;
use App\Models\News;
use App\Models\Page;
use App\Models\PageBlock;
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
     * Найбільший розмір одного фото, КБ. Більші фото адмінка зменшує ще в браузері (public/js/admin.js).
     */
    public const MAX_UPLOAD_KILOBYTES = 2048;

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
     * Зберігає фото, яке адмін вставляє в текст блоку інфосторінки, з тією самою обробкою, що й фото новин. До
     * збереження блоку фото нікому не належить ({@see pruneUnusedEditorImages()}).
     *
     * @throws ValidationException файл пройшов валідацію, але його не вдалося розпакувати
     */
    public function storeEditorImage(UploadedFile $file): ImageData;

    /**
     * Id фото з тексту редактора за їхніми адресами. Адреси чужих сайтів, base64 і фото, яких уже немає, до результату
     * не потрапляють.
     *
     * @param  list<string>  $sources
     * @return array<string, int>
     */
    public function editorImageIds(array $sources): array;

    /**
     * Текст редактора, у якому адреси завантажених фото — без домену. Скопійоване в редакторі фото браузер вставляє з
     * повною адресою, і після зміни домену воно вважалося б чужим: його зв'язок з блоком і файл було б видалено.
     */
    public function withRelativeImageUrls(?string $html): ?string;

    /**
     * Id фото з текстів блоків сторінки.
     *
     * @return list<int>
     */
    public function pageImageIds(Page $page): array;

    /**
     * Прив'язує до блоку фото з його тексту. Прибрані з тексту фото лише відв'язуються: їх могли перенести в інший блок,
     * тож видаляє їх {@see deleteUnused()}, коли збережено всі блоки.
     */
    public function syncBlockImages(PageBlock $block): void;

    /**
     * Видаляє ті з переданих зображень, які ніде не використовуються; файли — після коміту транзакції викликача.
     *
     * @param  list<int>  $ids
     */
    public function deleteUnused(array $ids): void;

    /**
     * Видаляє фото, які додали в редактор, але форму не зберегли. Свіжі лишаються: форма з ними може бути ще відкрита.
     *
     * @return int кількість видалених фото
     */
    public function pruneUnusedEditorImages(): int;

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
