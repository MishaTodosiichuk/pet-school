import {onBeforeUnmount, onMounted, watch, type Ref, type WatchSource} from 'vue'
import {gsap, MOTION_EASE, motionDuration, startSkeletonPulse} from '@/modules/app/composables'

/**
 * Скелетони фото в тексті блоку. Текст виводиться через v-html, тож LoadingImage тут не вставити: скелетоном стає саме
 * фото (клас is-loading у rich-text.scss), місце під яке тримають його width і height. Після завантаження воно
 * проявляється. Прев'ю відео має власне тло, тому його не чіпаємо.
 */
export function useTextImages(container: Ref<HTMLElement | null>, text: WatchSource) {
    let cleanups: (() => void)[] = []

    const cleanUp = () => {
        cleanups.forEach(cleanup => cleanup())
        cleanups = []
    }

    const trackImage = (image: HTMLImageElement) => {
        // Фото вже в кеші браузера: показуємо одразу, без анімації
        if (image.complete) return

        const stopPulse = startSkeletonPulse(image)

        // Після помилки теж: замість скелетона видно alt
        const show = () => {
            stopPulse()
            image.classList.remove('is-loading')

            gsap.fromTo(image, {opacity: 0}, {
                opacity: 1,
                duration: motionDuration(),
                ease: MOTION_EASE,
                clearProps: 'opacity',
            })
        }

        image.classList.add('is-loading')
        // Для друку таке фото показує стиль в App.vue
        image.dataset.loadingImage = ''
        image.addEventListener('load', show, {once: true})
        image.addEventListener('error', show, {once: true})

        cleanups.push(() => {
            image.removeEventListener('load', show)
            image.removeEventListener('error', show)
            stopPulse()
            gsap.killTweensOf(image)
        })
    }

    const trackImages = () => {
        cleanUp()

        container.value?.querySelectorAll<HTMLImageElement>('img:not(.rich-text-video img)').forEach(trackImage)
    }

    onMounted(trackImages)
    watch(text, trackImages, {flush: 'post'})
    onBeforeUnmount(cleanUp)
}
