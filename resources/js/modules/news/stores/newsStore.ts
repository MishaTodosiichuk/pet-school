import {defineStore} from 'pinia'
import {NewsType, ItemShowType} from '@/modules/news/types/news'
import {LinksType, MetaType} from "@/modules/app/types/pagination";
import type {LoadErrorType} from "@/modules/app/types";

import {apiNews} from "@/modules/news/api";
import {useRequest} from "@/modules/app/composables";

// Номер останнього запиту списку: відповідь старішого, яка прийшла пізніше, не перезаписує новішу
let lastListRequest = 0

export const useNewsStore = defineStore('news', {
    state: () => ({
        news: [] as NewsType[],
        newsError: null as LoadErrorType | null,
        singleNews: null as ItemShowType | null,
        singleNewsError: null as LoadErrorType | null,
        filters: {
            dates: null as string[] | null
        },
        links: null as LinksType | null,
        meta: null as MetaType | null,
        isLoading: false,
    }),

    actions: {
        // applyAfter — дані застосовуються лише після нього (наприклад, прокрутки вгору), хоч запит іде одразу
        async getNews(page = 1, append = false, dates?: string[] | null, applyAfter?: Promise<void>) {
            if (dates !== undefined) {
                this.filters.dates = dates
            }

            const request = ++lastListRequest
            let requestError: LoadErrorType | null = null

            this.isLoading = true

            const data = await useRequest(apiNews.getNews({
                page,
                startDate: this.filters.dates?.[0],
                endDate: this.filters.dates?.[1],
            }), 'Помилка завантаження списку новин:', (error) => {
                requestError = error
            })

            await applyAfter

            if (request !== lastListRequest) return

            this.newsError = requestError

            if (data) {
                this.news = append
                    ? [...this.news, ...data.data]
                    : data.data

                this.links = data.links
                this.meta = data.meta
            }

            this.isLoading = false
        },

        async getNewsBySlug(slug: string) {
            // Скидаємо попередню новину, щоб після невдалого запиту сторінка не показала чужу
            this.singleNews = null
            this.singleNewsError = null

            const res = await useRequest(apiNews.getNewsBySlug(slug), 'Помилка завантаження новини:', (error) => {
                this.singleNewsError = error
            })

            this.singleNews = res?.data ?? null
        },

        async incrementViews(slug: string) {
            await apiNews.incrementViews(slug).catch(() => {})
        }
    }
})
export default useNewsStore
