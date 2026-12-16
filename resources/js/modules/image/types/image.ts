export interface ImageType {
    url: string,
    // Зменшена WebP-копія для прев'ю; null, якщо її ще не створено (зображення не з адмінки)
    thumbUrl: string | null,
    // Менша WebP-копія (до 720px завширшки) для srcset; null, якщо її ще не створено
    thumbSmallUrl: string | null,
    // Фактичні ширини копій від бекенду (дескриптори w у srcset); null, доки images:optimize їх не записав
    thumbWidth: number | null,
    thumbSmallWidth: number | null,
    alt: string | null,
    width: number | null,
    height: number | null,
}

export interface ImageResponseType {
    data: ImageType[];
}
