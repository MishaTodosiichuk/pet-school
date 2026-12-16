import {defineStore} from 'pinia'

import {useRequest} from '@/modules/app/composables'
import {ImageType} from "@/modules/image/types";
import {apiImage} from "@/modules/image/api";

export const useImageStore = defineStore('image', {
    state: () => ({
        images: [] as ImageType[],
        randomImages: [] as ImageType[],
    }),

    getters: {},

    actions: {
        async getRandomImages() {
            const res = await useRequest(apiImage.getRandomImages(), 'Помилка завантаження зображень:')

            if (res) {
                this.randomImages = res.data
            }
        }
    }
});
