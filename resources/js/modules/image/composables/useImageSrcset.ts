import type {ImageType} from '@/modules/image/types'

/**
 * srcset з двох WebP-копій: браузер бере малу, якщо її ширини досить для місця на екрані з урахуванням щільності
 * пікселів. Ширини копій бекенд записує під час їх створення. Без копій чи ширин (зображення ще не оброблене) srcset
 * немає, і показується src.
 */
export const imageSrcset = (image: ImageType | null | undefined): string | undefined => {
    if (!image?.thumbUrl || !image.thumbSmallUrl || !image.thumbWidth || !image.thumbSmallWidth) {
        return undefined
    }

    // Невелике зображення: обидві копії однакової ширини, а однакові дескриптори в srcset недопустимі
    if (image.thumbSmallWidth === image.thumbWidth) {
        return `${image.thumbSmallUrl} ${image.thumbSmallWidth}w`
    }

    return `${image.thumbSmallUrl} ${image.thumbSmallWidth}w, ${image.thumbUrl} ${image.thumbWidth}w`
}
