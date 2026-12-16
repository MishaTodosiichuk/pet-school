<?php

declare(strict_types=1);

namespace App\Services\Image;

use App\Data\ImageData;
use App\Models\News;
use App\Models\PhotoGallery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

interface ImageServiceInterface
{
    /**
     * Випадкові зображення для блоку фото на сайті.
     *
     * @return Collection<int, ImageData>
     */
    public function getRandomImages(int $limit = 10): Collection;

    /**
     * Лишає за власником вибрані наявні зображення, зберігає нові файли й прив'язує їх до нього.
     * Зображення, яких немає в $keptImageIds, від власника відв'язуються; ті з них, що більше ніде не використовуються,
     * видаляються разом із файлом.
     *
     * @param  list<int|string>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     */
    public function syncImages(News|PhotoGallery $owner, array $keptImageIds, array $uploads): void;

    /**
     * Створює зменшені копії й записує розміри для завантажених раніше зображень, яким бракує хоча б однієї копії.
     * Повторний запуск обробляє лише ті, що лишилися.
     *
     * @return int кількість оброблених зображень
     */
    public function optimizeStoredImages(): int;
}
