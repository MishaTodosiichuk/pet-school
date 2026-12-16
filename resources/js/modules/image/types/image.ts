export interface ImageType {
    url: string,
    alt: string | null,
    width: number | null,
    height: number | null,
}

export interface ImageResponseType {
    data: ImageType[];
}
