import type {ImageType} from '@/modules/image/types'

// Мають збігатися з ImageService::THUMB_MAX_SIDE і THUMB_SMALL_MAX_WIDTH
const THUMB_MAX_SIDE = 1024
const THUMB_SMALL_MAX_WIDTH = 720

/**
 * srcset з двох WebP-копій: браузер бере малу, якщо її ширини досить для місця на екрані з урахуванням щільності
 * пікселів. Ширини копій рахуються з розмірів оригіналу так само, як їх зменшує бекенд. Без копій чи розмірів
 * (зображення ще не оброблене) srcset немає, і показується src.
 */
export const imageSrcset = (image: ImageType | null | undefined): string | undefined => {
    if (!image?.thumbUrl || !image.thumbSmallUrl || !image.width || !image.height) {
        return undefined
    }

    const thumbWidth = Math.round(image.width * Math.min(1, THUMB_MAX_SIDE / Math.max(image.width, image.height)))
    const smallWidth = Math.min(THUMB_SMALL_MAX_WIDTH, thumbWidth)

    // Невелике зображення: обидві копії однакової ширини, а однакові дескриптори в srcset недопустимі
    if (smallWidth === thumbWidth) {
        return `${image.thumbSmallUrl} ${smallWidth}w`
    }

    return `${image.thumbSmallUrl} ${smallWidth}w, ${image.thumbUrl} ${thumbWidth}w`
}
