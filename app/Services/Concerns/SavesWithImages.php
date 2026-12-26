<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Services\BaseService;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelData\Data;

/**
 * Збереження запису модуля з зображеннями (новини, галереї) однією транзакцією: якщо обробка зображення впала, запис
 * не створюється й не змінюється (і повторне збереження не дасть дубля зі slug «…-2»).
 *
 * Для сервісів на {@see BaseService}: запис зберігає його репозиторій з атрибутами {@see attributes()},
 * зображення — {@see imageService()}.
 */
trait SavesWithImages
{
    /**
     * @param  list<int|string>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     */
    protected function createWithImages(Data $data, array $keptImageIds, array $uploads): Data
    {
        return DB::transaction(function () use ($data, $keptImageIds, $uploads): Data {
            $owner = $this->repository->create($this->attributes($data));

            $this->imageService()->syncImages($owner, $keptImageIds, $uploads);

            return ($this->dataClass())::from($owner);
        });
    }

    /**
     * @param  list<int|string>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     */
    protected function updateWithImages(Model $model, Data $data, array $keptImageIds, array $uploads): Data
    {
        return DB::transaction(function () use ($model, $data, $keptImageIds, $uploads): Data {
            $owner = $this->repository->update($model, $this->attributes($data, $model));

            $this->imageService()->syncImages($owner, $keptImageIds, $uploads);

            return ($this->dataClass())::from($owner);
        });
    }

    abstract protected function imageService(): ImageServiceInterface;
}
