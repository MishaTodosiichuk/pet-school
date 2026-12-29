import {defineStore} from 'pinia'

import {useRequest} from '@/modules/app/composables'
import {ImageType} from "@/modules/image/types";
import {apiImage} from "@/modules/image/api";

// Номер останнього запиту: старіша відповідь, що прийшла пізніше, не підмінює вже показані фото
let lastRandomRequest = 0

export const useImageStore = defineStore('image', {
    state: () => ({
        randomImages: [] as ImageType[],
    }),

    actions: {
        async getRandomImages() {
            const request = ++lastRandomRequest

            const res = await useRequest(apiImage.getRandomImages(), 'Помилка завантаження зображень:')

            if (res && request === lastRandomRequest) {
                this.randomImages = res.data
            }
        }
    }
});
