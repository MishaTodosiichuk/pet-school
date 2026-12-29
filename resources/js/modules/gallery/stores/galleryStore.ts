import { defineStore } from 'pinia'
import {useRequest} from '@/modules/app/composables'
import {GalleryType} from "@/modules/gallery/types";
import {apiGallery} from "@/modules/gallery/api";
import type {LoadErrorType} from "@/modules/app/types";

// Номер останнього запиту слайдера: завершення старішого не прибирає заглушку, поки йде новіший
let lastMainRequest = 0
// Те саме для сторінки «Фотогалерея»: збій старішого запиту не показує помилку, поки йде новіший
let lastPageRequest = 0

export const useGalleryStore = defineStore('gallery', {
    state: () => ({
        mainGallery: null as GalleryType | null,
        pageGallery: null as GalleryType | null,
        pageGalleryError: null as LoadErrorType | null,
        // Лише для слайдера на головній: відповідь сторінки «Фотогалерея» не має прибирати його заглушку
        isLoading: false
    }),

    actions: {
        async fetchGallery(
            endpoint: 'main-gallery' | 'page-gallery',
            target: 'mainGallery' | 'pageGallery',
            onError: (error: LoadErrorType) => void,
        ) {
            const res = await useRequest(apiGallery.fetchGallery(endpoint), `Помилка завантаження ${endpoint}:`, onError)

            if (res) {
                this[target] = res.data
            }
        },

        async getMainGallery() {
            const request = ++lastMainRequest

            this.isLoading = true

            await this.fetchGallery('main-gallery', 'mainGallery', (error) => {
                // Галерею зняли з публікації: фото з попереднього перегляду теж прибираємо
                if (request === lastMainRequest && error === 'not-found') this.mainGallery = null
            })

            if (request === lastMainRequest) this.isLoading = false
        },

        async getPageGallery() {
            const request = ++lastPageRequest

            this.pageGalleryError = null

            await this.fetchGallery('page-gallery', 'pageGallery', (error) => {
                if (request !== lastPageRequest) return

                this.pageGalleryError = error

                // Як і в слайдері: зняті з публікації фото не лишаються на екрані
                if (error === 'not-found') this.pageGallery = null
            })
        }
    }
});
