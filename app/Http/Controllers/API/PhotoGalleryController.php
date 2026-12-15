<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\PhotoGalleryResource;
use App\Services\PhotoGallery\PhotoGalleryServiceInterface;

class PhotoGalleryController extends Controller
{
    public function __construct(public PhotoGalleryServiceInterface $photoGalleryService) {}

    public function getMainGallery(): PhotoGalleryResource
    {
        return new PhotoGalleryResource(
            $this->photoGalleryService->getPublishedByKey(PhotoGalleryServiceInterface::MAIN_SLIDER_KEY)
        );
    }

    public function getPageGallery(): PhotoGalleryResource
    {
        return new PhotoGalleryResource(
            $this->photoGalleryService->getPublishedByKey(PhotoGalleryServiceInterface::PAGE_GALLERY_KEY)
        );
    }
}
