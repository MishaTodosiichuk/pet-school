import axios from "axios";
import {MenuPageInfoType} from "@/modules/infoPage/types";

export const apiInfoPage = {
    getPageData (slug: string) {
        return axios.get<MenuPageInfoType>(`/api/page-info-by-slug/${encodeURIComponent(slug)}`);
    }
}
