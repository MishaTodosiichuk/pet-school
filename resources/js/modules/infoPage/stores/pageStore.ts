import {defineStore} from 'pinia'

import {MenuPageInfoType} from "@/modules/infoPage/types";
import {apiInfoPage} from "@/modules/infoPage/api";
import {useRequest} from "@/modules/app/composables";
import type {LoadErrorType} from "@/modules/app/types";

export const usePageStore = defineStore('page', {
    state: () => ({
        pageInfo: null as MenuPageInfoType | null,
        pageError: null as LoadErrorType | null,
    }),

    getters: {},

    actions: {
        async getPageData (slug: string) {
            // Скидаємо попередню сторінку, щоб після невдалого запиту не показати чужу
            this.pageInfo = null
            this.pageError = null

            this.pageInfo = await useRequest(apiInfoPage.getPageData(slug), 'Помилка завантаження даних:', (error) => {
                this.pageError = error
            })
        }
    }
})
