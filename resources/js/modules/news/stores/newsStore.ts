import {defineStore} from 'pinia'
import {useLoading} from '@/modules/app/composables/useLoading'

const {showLoading, hideLoading} = useLoading()

import {NewsType, ItemShowType} from '@/modules/news/types/news'
import {LinksType, MetaType} from "@/modules/app/types/pagination";

import {apiNews} from "@/modules/news/api";
import {useRequest} from "@/modules/app/composables";

export const useNewsStore = defineStore('news', {
    state: () => ({
        news: [] as NewsType[],
        singleNews: null as ItemShowType | null,
        filters: {
            dates: null as string[] | null
        },
        links: null as LinksType | null,
        meta: null as MetaType | null,
        isLoading: false,
    }),

    actions: {
        async getNews(page = 1, append = false, dates?: string[] | null) {
            if (dates !== undefined) {
                this.filters.dates = dates
            }

            this.isLoading = true
            await showLoading()

            try {
                const res = await apiNews.getNews({
                    page,
                    startDate: this.filters.dates?.[0],
                    endDate: this.filters.dates?.[1],
                })

                const data = res.data

                this.news = append
                    ? [...this.news, ...data.data]
                    : data.data

                this.links = data.links
                this.meta = data.meta
            } catch (error) {
                console.error(
                    'Помилка завантаження списку новин:',
                    error
                )
            } finally {
                hideLoading()
                this.isLoading = false
            }
        },

        async getNewsBySlug(slug: string) {
            // Скидаємо попередню новину, щоб після невдалого запиту сторінка не показала чужу
            this.singleNews = null

            const res = await useRequest(apiNews.getNewsBySlug(slug), 'Помилка завантаження новини:')

            this.singleNews = res?.data ?? null
        },

        async incrementViews(slug: string) {
            await apiNews.incrementViews(slug).catch(() => {})
        }
    }
})
export default useNewsStore
