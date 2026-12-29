import axios from "axios";
import type {LoadErrorType} from "@/modules/app/types";

/**
 * Виконує запит і повертає тіло відповіді. Помилку (404, 500, мережа) логує й повертає
 * null — рішення, що показати користувачу, лишається за сторінкою. onError отримує, чого саме бракує: запису (404)
 * чи відповіді взагалі, щоб сторінка не показувала «не знайдено» на збій сервера.
 */
export const useRequest = async <T>(
    request: Promise<{ data: T }>,
    errorMessage: string,
    onError?: (error: LoadErrorType) => void,
): Promise<T | null> => {
    try {
        return (await request).data
    } catch (error) {
        console.error(errorMessage, error)

        onError?.(axios.isAxiosError(error) && error.response?.status === 404 ? 'not-found' : 'failed')

        return null
    }
}
