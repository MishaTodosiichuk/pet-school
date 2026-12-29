import {defineStore} from 'pinia'
import {NewsType, ItemShowType} from '@/modules/news/types/news'
import {MetaType} from "@/modules/app/types/pagination";
import type {LoadErrorType} from "@/modules/app/types";

import {apiNews} from "@/modules/news/api";
import {useRequest} from "@/modules/app/composables";

// Номер останнього запиту списку: відповідь старішого, яка прийшла пізніше, не перезаписує новішу
let lastListRequest = 0
// Те саме для окремої новини
let lastSingleRequest = 0

export const useNewsStore = defineStore('news', {
    state: () => ({
        news: [] as NewsType[],
        newsError: null as LoadErrorType | null,
        singleNews: null as ItemShowType | null,
        singleNewsError: null as LoadErrorType | null,
        filters: {
            dates: null as string[] | null
        },
        meta: null as MetaType | null,
        isLoading: false,
        // Довантаження («Показати ще»): наявні новини лишаються на екрані
        isAppending: false,
    }),

    actions: {
        // applyAfter — дані застосовуються лише після нього (наприклад, прокрутки вгору), хоч запит іде одразу
        async getNews(page = 1, append = false, dates?: string[] | null, applyAfter?: Promise<void>): Promise<LoadErrorType | null> {
            // Новий період запам'ятовується лише разом зі своїми новинами: після збою лишаються старі, і «Показати ще»
            // має довантажувати їх, а не новини нового періоду
            const period = dates === undefined ? this.filters.dates : dates

            const request = ++lastListRequest
            let requestError: LoadErrorType | null = null

            this.isLoading = true
            this.isAppending = append

            const data = await useRequest(apiNews.getNews({
                page,
                startDate: period?.[0],
                endDate: period?.[1],
            }), 'Помилка завантаження списку новин:', (error) => {
                requestError = error
            })

            await applyAfter

            if (request !== lastListRequest) return null

            this.newsError = requestError

            if (data) {
                this.filters.dates = period
                this.news = append
                    ? [...this.news, ...data.data]
                    : data.data

                this.meta = data.meta
            }

            this.isLoading = false

            return requestError
        },

        async getNewsBySlug(slug: string) {
            // Скидаємо попередню новину, щоб після невдалого запиту сторінка не показала чужу
            this.singleNews = null
            this.singleNewsError = null

            const request = ++lastSingleRequest
            let requestError: LoadErrorType | null = null

            const res = await useRequest(apiNews.getNewsBySlug(slug), 'Помилка завантаження новини:', (error) => {
                requestError = error
            })

            if (request !== lastSingleRequest) return

            this.singleNews = res?.data ?? null
            this.singleNewsError = requestError
        },

        async incrementViews(slug: string) {
            await apiNews.incrementViews(slug).catch(() => {})
        }
    }
})
