<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Data\MenuData;
use App\Data\PageBlockData;
use App\Data\PageData;
use App\Http\Resources\Concerns\FormatsPublishedDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin MenuData
 */
class MenuWithPageInfoResource extends JsonResource
{
    use FormatsPublishedDate;

    public function toArray(Request $request): array
    {
        return [
            'title' => $this->title,
            'page' => $this->page instanceof PageData ? [
                'title' => $this->page->title,
                'blocks' => $this->page->blocks->map(fn (PageBlockData $block) => [
                    'uuid' => $block->uuid,
                    'title' => $block->title,
                    'text' => $block->text,
                    'filePath' => $block->file ? Storage::disk('public')->url($block->file) : null,
                    'published' => $this->publishedDate($block->created_at),
                ])->all(),
            ] : null,
        ];
    }
}
