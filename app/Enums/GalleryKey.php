<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Ключі галерей, які сайт показує цілком. З решти опублікованих він бере лише випадкові фото для добірки.
 */
enum GalleryKey: string
{
    case MainSlider = 'main_slider';

    case PageGallery = 'page_gallery';
}
