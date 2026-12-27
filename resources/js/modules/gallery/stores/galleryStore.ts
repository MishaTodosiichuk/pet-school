import { defineStore } from 'pinia'
import {useRequest} from '@/modules/app/composables'
import {GalleryType} from "@/modules/gallery/types";
import {apiGallery} from "@/modules/gallery/api";
import type {LoadErrorType} from "@/modules/app/types";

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
            onError?: (error: LoadErrorType) => void,
        ) {
            const res = await useRequest(apiGallery.fetchGallery(endpoint), `Помилка завантаження ${endpoint}:`, onError)

            if (res) {
                this[target] = res.data
            }
        },

        async getMainGallery() {
            this.isLoading = true

            await this.fetchGallery('main-gallery', 'mainGallery')

            this.isLoading = false
        },

        async getPageGallery() {
            this.pageGalleryError = null

            await this.fetchGallery('page-gallery', 'pageGallery', (error) => {
                this.pageGalleryError = error
            })
        }
    }
});
