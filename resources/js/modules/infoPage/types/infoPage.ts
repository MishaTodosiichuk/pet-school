export interface PageInfoType {
    title: string;
    blocks: PageBlockType[];
}

/** Відповідь /api/page-info-by-slug: пункт меню й прив'язана до нього сторінка */
export interface MenuPageInfoType {
    title: string;
    page: PageInfoType | null;
}

export interface PageBlockType {
    uuid: string;
    title: string | null;
    text: string | null;
    filePath: string | null;
    published: string | null;
}
