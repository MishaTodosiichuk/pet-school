<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\ImageResource;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ImageController extends Controller
{
    public function getRandomImage(ImageServiceInterface $imageService): AnonymousResourceCollection
    {
        return ImageResource::collection($imageService->getRandomImages());
    }
}
