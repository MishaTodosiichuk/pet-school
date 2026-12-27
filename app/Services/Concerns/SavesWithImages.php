<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Repositories\BaseRepository;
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
 * Для сервісів на {@see BaseService}: запис зберігає {@see repository()} з атрибутами {@see attributes()}, DTO будує
 * {@see dataClass()}, зображення — {@see imageService()}. Усі вони оголошені тут абстрактними, тож сервіс без них не
 * збереться.
 *
 * @template TData of Data DTO модуля, яке віддає {@see dataClass()}
 */
trait SavesWithImages
{
    /**
     * @param  list<int|string>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     * @return TData
     */
    protected function createWithImages(Data $data, array $keptImageIds, array $uploads): Data
    {
        return DB::transaction(function () use ($data, $keptImageIds, $uploads): Data {
            $owner = $this->repository()->create($this->attributes($data));

            $this->imageService()->syncImages($owner, $keptImageIds, $uploads);
            $this->contentChanged();

            return ($this->dataClass())::from($owner);
        });
    }

    /**
     * @param  list<int|string>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     * @param  list<int>  $loadedImageIds
     * @return TData
     */
    protected function updateWithImages(Model $model, Data $data, array $keptImageIds, array $uploads, array $loadedImageIds): Data
    {
        return DB::transaction(function () use ($model, $data, $keptImageIds, $uploads, $loadedImageIds): Data {
            // До збереження: update() змінює цю саму модель
            $previousTitle = $model->title;
            $owner = $this->repository()->update($model, $this->attributes($data, $model));

            $this->imageService()->syncImages($owner, $keptImageIds, $uploads, $loadedImageIds);
            $this->imageService()->updateAltAfterRename($owner, $previousTitle);
            $this->contentChanged();

            return ($this->dataClass())::from($owner);
        });
    }

    abstract protected function repository(): BaseRepository;

    /**
     * @return class-string<TData>
     */
    abstract protected function dataClass(): string;

    abstract protected function attributes(Data $data, ?Model $model = null): array;

    abstract protected function imageService(): ImageServiceInterface;

    abstract protected function contentChanged(): void;
}
