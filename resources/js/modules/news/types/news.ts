
import {LinksType, MetaType} from "@/modules/app/types/pagination";
import {ImageType} from "@/modules/image/types";

interface BaseItem {
    title: string
    slug: string
    viewsCount: number
    published: string | null
    image: ImageType | null
}

// Картка списку: excerpt — текстовий анонс без HTML, виводиться як текст
export interface NewsType extends BaseItem {
    excerpt: string
}

// Сторінка новини: description — повний HTML опису (через sanitizeHtml і v-html)
export interface ItemShowType extends BaseItem {
    description: string
    images: ImageType[]
}
export interface ResponseType {
    links: LinksType,
    meta: MetaType,
    data: NewsType[]
}

export interface SingleResponseType {
    data: ItemShowType
}
