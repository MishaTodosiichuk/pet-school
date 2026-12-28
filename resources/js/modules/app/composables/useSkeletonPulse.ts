import {onMounted, onUnmounted, type Ref} from 'vue'
import {gsap, NO_MOTION_PREFERENCE_QUERY} from './useGsap'

/**
 * Мерехтіння скелетона, поки вантажиться контент. Анімація йде, лише коли елемент на екрані: у галереї заглушок можуть
 * бути десятки, а фото нижче вантажаться аж після прокрутки. За «Зменшити рух» скелетон нерухомий.
 * Повертає функцію, яка зупиняє мерехтіння й відновлює прозорість.
 */
export const startSkeletonPulse = (el: HTMLElement): (() => void) => {
    const mm = gsap.matchMedia()

    mm.add(NO_MOTION_PREFERENCE_QUERY, () => {
        const pulse = gsap.to(el, {
            opacity: 0.45,
            duration: 0.8,
            ease: 'sine.inOut',
            repeat: -1,
            yoyo: true,
            paused: true,
        })

        const observer = new IntersectionObserver((entries) => {
            pulse.paused(!entries[entries.length - 1].isIntersecting)
        })

        observer.observe(el)

        return () => observer.disconnect()
    })

    return () => mm.revert()
}

/** Мерехтіння елемента компонента: від монтування до розмонтування. */
export function useSkeletonPulse(target: Ref<HTMLElement | null>) {
    let stopPulse: (() => void) | undefined

    onMounted(() => {
        if (target.value) stopPulse = startSkeletonPulse(target.value)
    })

    onUnmounted(() => stopPulse?.())
}
