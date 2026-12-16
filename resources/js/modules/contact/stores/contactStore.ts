import {defineStore} from 'pinia'
import axios from 'axios'
import {ContactType, FeedbackFormType} from "@/modules/contact/types/contact";
import {useLoading} from '@/modules/app/composables/useLoading'
import {useRequest} from '@/modules/app/composables'
import {apiContact} from "@/modules/contact/api";

const {wrap} = useLoading()

export const useContactStore = defineStore('contact', {
    state: () => ({
        contact: null as ContactType | null,
        errors: {} as Record<string, string[]>,
        isSubmitting: false
    }),

    getters: {},

    actions: {
        async getContact() {
            const res = await useRequest(apiContact.getContact(), 'Помилка завантаження контактів:')

            if (res) {
                this.contact = res.data
            }
        },
        // Не через useRequest: сторінці потрібні помилки валідації (422) з відповіді
        async sendFeedback(formData: FeedbackFormType) {
            this.isSubmitting = true;
            this.errors = {};
            try {
                await wrap(() => apiContact.sendFeedback(formData));
                return true;
            } catch (error: unknown) {
                if (axios.isAxiosError<{ errors: Record<string, string[]> }>(error) && error.response?.status === 422) {
                    this.errors = error.response.data.errors;
                }
                console.error('Помилка відправки', error);
                return false;
            } finally {
                this.isSubmitting = false;
            }
        }
    }
});
