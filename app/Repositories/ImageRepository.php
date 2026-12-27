<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Image;
use App\Models\News;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PhotoGallery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\LazyCollection;

class ImageRepository extends BaseRepository
{
    protected function modelClass(): string
    {
        return Image::class;
    }

    /**
     * Випадкові зображення опублікованих новин і галерей. Фото чернеток і видалених (soft delete) записів на сайт не
     * потрапляють, хоч самі зображення й лишаються в базі до відновлення запису.
     *
     * @return Collection<int, Image>
     */
    public function randomPublished(int $limit): Collection
    {
        return $this->query()
            ->where(fn ($query) => $query
                ->whereHas('news', fn ($news) => $news->published())
                ->orWhereHas('photoGalleries', fn ($galleries) => $galleries->published()))
            ->inRandomOrder()
            ->limit($limit)
            ->get();
    }

    /**
     * @return list<int>
     */
    public function idsOfOwner(News|PhotoGallery $owner): array
    {
        return $owner->images()->pluck('images.id')->all();
    }

    /**
     * Змінює опис (alt) зображень власника, у яких він дорівнює $from.
     */
    public function replaceAltOfOwner(News|PhotoGallery $owner, string $from, string $to): void
    {
        $this->query()->whereKey($this->idsOfOwner($owner))->where('alt', $from)->update(['alt' => $to]);
    }

    /**
     * Зображення з переданих id, які ніде не використовуються.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Image>
     */
    public function orphanedAmong(array $ids): Collection
    {
        return $this->unused()->whereKey($ids)->get();
    }

    /**
     * Невикористані зображення з теки, завантажені до вказаного часу.
     *
     * @param  string  $urlPrefix  початок адреси файлів теки
     * @return Collection<int, Image>
     */
    public function unusedUploadedBefore(string $urlPrefix, Carbon $moment): Collection
    {
        return $this->unused()
            ->where('disk', 'public')
            ->whereLike('url', $urlPrefix.'%')
            ->where('created_at', '<', $moment)
            ->get();
    }

    /**
     * Зображення, не прив'язані ні до новини, ні до галереї, ні до тексту блоку. Прив'язка до видаленого (soft delete)
     * запису теж рахується: його можна відновити разом із зображеннями.
     */
    private function unused(): Builder
    {
        return $this->query()
            ->whereNotIn('id', fn ($query) => $query->select('image_id')->from('image_news'))
            ->whereNotIn('id', fn ($query) => $query->select('image_id')->from('photo_galleries_image'))
            ->whereNotIn('id', fn ($query) => $query->select('image_id')->from('page_block_image'));
    }

    /**
     * Id зображень за адресами їхніх зменшених копій.
     *
     * @param  list<string>  $thumbUrls
     * @return array<string, int>
     */
    public function idsByThumbUrl(array $thumbUrls): array
    {
        return $this->query()->whereIn('thumb_url', $thumbUrls)->pluck('id', 'thumb_url')->all();
    }

    /**
     * Id зображень з текстів усіх блоків сторінки.
     *
     * @return list<int>
     */
    public function idsOfPageBlocks(Page $page): array
    {
        return $this->query()
            ->whereHas('pageBlocks', fn ($blocks) => $blocks->where('page_id', $page->id))
            ->pluck('id')
            ->all();
    }

    /**
     * @param  list<int>  $imageIds
     */
    public function syncToBlock(PageBlock $block, array $imageIds): void
    {
        $block->images()->sync($imageIds);
    }

    /**
     * Зображення на диску public (завантажені через адмінку), яким бракує хоча б однієї зменшеної копії чи її ширини. Перебір за
     * id, тож оновлювати копії під час обходу безпечно. Ті, обробка яких уже впала, — лише з $includeFailed.
     *
     * @return LazyCollection<int, Image>
     */
    public function uploadedWithoutThumbs(bool $includeFailed = false): LazyCollection
    {
        return $this->query()
            ->where('disk', 'public')
            ->when(! $includeFailed, fn ($query) => $query->whereNull('thumbs_failed_at'))
            ->where(fn ($query) => $query
                ->whereNull('thumb_url')
                ->orWhereNull('thumb_small_url')
                ->orWhereNull('thumb_width')
                ->orWhereNull('thumb_small_width'))
            ->lazyById();
    }

    /**
     * Усі зображення на диску public (завантажені через адмінку).
     *
     * @return LazyCollection<int, Image>
     */
    public function uploaded(): LazyCollection
    {
        return $this->query()->where('disk', 'public')->lazyById();
    }

    /**
     * Замінює набір зображень власника переданими id.
     *
     * @param  list<int>  $imageIds
     */
    public function syncToOwner(News|PhotoGallery $owner, array $imageIds): void
    {
        if ($owner instanceof News) {
            $owner->images()->sync($imageIds);

            return;
        }

        // Галерея показує зображення за pivot sort_order: позиція в списку і є порядок
        $owner->images()->sync(
            collect($imageIds)->values()->mapWithKeys(fn (int $id, int $position) => [$id => ['sort_order' => $position]])->all()
        );
    }
}
