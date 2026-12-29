import {onScopeDispose, ref} from 'vue'
import {isNavigationFailure, NavigationFailureType, START_LOCATION, useRouter} from 'vue-router'
import {isPendingNavigation} from '@/modules/app/utils/pendingNavigation'

// Код сторінки зазвичай приходить швидше: скелетон на коротку мить лише блимав би
const PAGE_LOADING_DELAY_MS = 300

/**
 * Завантаження коду сторінки під час переходу. isPageLoading — перехід на іншу сторінку затягнувся; isLoadFailed — код
 * першої сторінки не завантажився (обрив зв'язку): роутер перше відкриття не повторює.
 */
export function usePageLoading() {
    const router = useRouter()
    const isPageLoading = ref(false)
    const isLoadFailed = ref(false)
    let timer: ReturnType<typeof setTimeout> | undefined

    const finishLoading = () => {
        clearTimeout(timer)
        isPageLoading.value = false
    }

    const removeHooks = [
        router.beforeEach((to, from) => {
            clearTimeout(timer)
            isLoadFailed.value = false

            // Перше відкриття сторінки ще не має, а зміна лише query чи hash коду не вантажить
            if (from === START_LOCATION || to.path === from.path) return

            timer = setTimeout(() => {
                isPageLoading.value = true
            }, PAGE_LOADING_DELAY_MS)
        }),
        router.afterEach((_to, _from, failure) => {
            // Перехід скасував новіший: стан належить уже йому
            if (isNavigationFailure(failure, NavigationFailureType.cancelled)) return

            finishLoading()
        }),
        router.onError((_error, to, from) => {
            // Не завантажилася сторінка, від якої відвідувач уже відмовився: стан належить новішому переходу
            if (!isPendingNavigation(to)) return

            finishLoading()
            isLoadFailed.value = from === START_LOCATION
        }),
    ]

    onScopeDispose(() => {
        clearTimeout(timer)
        removeHooks.forEach((removeHook) => removeHook())
    })

    return {isPageLoading, isLoadFailed}
}
