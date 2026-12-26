import {defineStore} from 'pinia'

import {MenuPageInfoType} from "@/modules/infoPage/types";
import {apiInfoPage} from "@/modules/infoPage/api";
import {useRequest} from "@/modules/app/composables";
import type {LoadErrorType} from "@/modules/app/types";

// Номер останнього запиту: відповідь (чи помилка) старішого, яка прийшла пізніше, не потрапляє на іншу сторінку
let lastPageRequest = 0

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

            const request = ++lastPageRequest
            let requestError: LoadErrorType | null = null

            const data = await useRequest(apiInfoPage.getPageData(slug), 'Помилка завантаження даних:', (error) => {
                requestError = error
            })

            if (request !== lastPageRequest) return

            this.pageInfo = data
            this.pageError = requestError
        }
    }
})
