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
        isLoading: false
    }),

    getters: {},

    actions: {
        async fetchGallery(
            endpoint: 'main-gallery' | 'page-gallery',
            target: 'mainGallery' | 'pageGallery',
            onError?: (error: LoadErrorType) => void,
        ) {
            this.isLoading = true

            const res = await useRequest(apiGallery.fetchGallery(endpoint), `Помилка завантаження ${endpoint}:`, onError)

            if (res) {
                this[target] = res.data
            }

            this.isLoading = false
        },

        async getMainGallery() {
            await this.fetchGallery('main-gallery', 'mainGallery')
        },

        async getPageGallery() {
            this.pageGalleryError = null

            await this.fetchGallery('page-gallery', 'pageGallery', (error) => {
                this.pageGalleryError = error
            })
        }
    }
});
