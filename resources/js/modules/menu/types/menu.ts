export interface MenuType {
    title: string,
    slug: string,
    children?: MenuType[]
}
export interface StaticMenuType {
    title: string,
    link: string,
}

export interface MenuResponseType {
    data: MenuType[];
}
