import {useLoading} from "@/modules/app/composables/useLoading";

/**
 * Виконує запит з індикатором завантаження й повертає тіло відповіді. Помилку (404, 500, мережа) логує й повертає
 * null — рішення, що показати користувачу, лишається за сторінкою.
 */
export const useRequest = async <T>(
    request: Promise<{ data: T }>,
    errorMessage: string,
): Promise<T | null> => {
    const {wrap} = useLoading()

    try {
        return (await wrap(() => request)).data
    } catch (error) {
        console.error(errorMessage, error)

        return null
    }
}
