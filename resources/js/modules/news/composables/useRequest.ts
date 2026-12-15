import {useLoading} from "@/modules/app/composables/useLoading";

/**
 * Виконує запит з індикатором завантаження. Помилку (404, 500, мережа) логує й повертає null — рішення, що показати
 * користувачу, лишається за сторінкою.
 */
export const useRequest = async <T>(
    request: Promise<{ data: { data: T } }>,
    errorMessage: string,
): Promise<T | null> => {

    const { showLoading, hideLoading } = useLoading()

    await showLoading()

    try {
        const res = await request

        return res.data.data
    } catch (error) {
        console.error(errorMessage, error)

        return null
    } finally {
        hideLoading()
    }
}
