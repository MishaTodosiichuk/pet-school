import { defineStore } from 'pinia'
import {useRequest} from '@/modules/app/composables'
import {GalleryType} from "@/modules/gallery/types";
import {apiGallery} from "@/modules/gallery/api";

export const useGalleryStore = defineStore('gallery', {
    state: () => ({
        mainGallery: null as GalleryType | null,
        pageGallery: null as GalleryType | null,
        isLoading: false
    }),

    getters: {},

    actions: {
        async fetchGallery(endpoint: 'main-gallery' | 'page-gallery', target: 'mainGallery' | 'pageGallery') {
            this.isLoading = true

            const res = await useRequest(apiGallery.fetchGallery(endpoint), `Помилка завантаження ${endpoint}:`)

            if (res) {
                this[target] = res.data
            }

            this.isLoading = false
        },

        async getMainGallery() {
            await this.fetchGallery('main-gallery', 'mainGallery')
        },

        async getPageGallery() {
            await this.fetchGallery('page-gallery', 'pageGallery')
        }
    }
});
