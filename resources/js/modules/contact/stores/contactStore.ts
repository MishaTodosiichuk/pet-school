import {defineStore} from 'pinia'
import axios from 'axios'
import {ContactType, FeedbackFormType, FeedbackResultType} from "@/modules/contact/types/contact";
import {useRequest} from '@/modules/app/composables'
import {apiContact} from "@/modules/contact/api";

export const useContactStore = defineStore('contact', {
    state: () => ({
        contact: null as ContactType | null,
    }),

    actions: {
        async getContact() {
            const res = await useRequest(apiContact.getContact(), 'Помилка завантаження контактів:')

            if (res) {
                this.contact = res.data
            }
        },
        // Не через useRequest: формі потрібні помилки валідації (422) з відповіді. Вони повертаються, а не лежать у
        // сторі: відповідь, що прийшла після виходу зі сторінки, не має потрапити на нову форму
        async sendFeedback(formData: FeedbackFormType): Promise<FeedbackResultType> {
            try {
                await apiContact.sendFeedback(formData);
                return {isSent: true, errors: {}};
            } catch (error: unknown) {
                console.error('Помилка відправки', error);

                if (axios.isAxiosError<{ errors: Record<string, string[]> }>(error) && error.response?.status === 422) {
                    return {isSent: false, errors: error.response.data.errors};
                }

                return {isSent: false, errors: {}};
            }
        }
    }
});
