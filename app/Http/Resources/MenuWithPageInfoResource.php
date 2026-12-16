<?php

namespace App\Http\Resources;

use App\Data\MenuData;
use App\Data\PageBlockData;
use App\Data\PageData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin MenuData
 */
class MenuWithPageInfoResource extends JsonResource
{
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
                    'filePath' => $block->file ? Storage::url($block->file) : null,
                    'published' => $block->created_at instanceof Carbon ? $block->created_at->format('d.m.Y H:i') : null,
                ])->all(),
            ] : null,
        ];
    }
}
