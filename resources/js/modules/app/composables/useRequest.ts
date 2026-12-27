import axios from "axios";
import {useLoading} from "@/modules/app/composables/useLoading";
import type {LoadErrorType} from "@/modules/app/types";

/**
 * Виконує запит з індикатором завантаження й повертає тіло відповіді. Помилку (404, 500, мережа) логує й повертає
 * null — рішення, що показати користувачу, лишається за сторінкою. onError отримує, чого саме бракує: запису (404)
 * чи відповіді взагалі, щоб сторінка не показувала «не знайдено» на збій сервера.
 */
export const useRequest = async <T>(
    request: Promise<{ data: T }>,
    errorMessage: string,
    onError?: (error: LoadErrorType) => void,
): Promise<T | null> => {
    const {wrap} = useLoading()

    try {
        return (await wrap(() => request)).data
    } catch (error) {
        console.error(errorMessage, error)

        onError?.(axios.isAxiosError(error) && error.response?.status === 404 ? 'not-found' : 'failed')

        return null
    }
}
