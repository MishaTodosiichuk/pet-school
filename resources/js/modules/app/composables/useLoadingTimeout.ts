import {onScopeDispose, ref} from 'vue'

const LOADING_TIMEOUT_MS = 15_000

/**
 * Очікування стороннього вмісту (карта, документ в iframe), який про збій може не повідомити: після межі очікування
 * статус стає timeout, щоб скелетон не мерехтів вічно. Якщо вміст усе ж завантажився пізніше, статус стає loaded.
 */
export function useLoadingTimeout() {
    const status = ref<'loading' | 'loaded' | 'timeout'>('loading')
    let timer: ReturnType<typeof setTimeout> | undefined

    const startLoading = () => {
        clearTimeout(timer)
        status.value = 'loading'
        timer = setTimeout(() => {
            status.value = 'timeout'
        }, LOADING_TIMEOUT_MS)
    }

    const finishLoading = () => {
        clearTimeout(timer)
        status.value = 'loaded'
    }

    onScopeDispose(() => clearTimeout(timer))

    return {status, startLoading, finishLoading}
}
