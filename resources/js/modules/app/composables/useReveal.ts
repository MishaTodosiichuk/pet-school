import {onMounted, onUnmounted, watch, type Ref, type WatchSource} from 'vue'
import {gsap, ScrollTrigger, MOTION_EASE, NO_MOTION_PREFERENCE_QUERY} from './useGsap'

/**
 * Поява елементів списку, коли вони доходять до екрана.
 * source — сам список: після його зміни (нова сторінка, «Показати ще») обробляються лише нові елементи.
 * Прихований стан ставить JS, тож без JS або з «Зменшити рух» контент видно одразу.
 */
export function useReveal(container: Ref<HTMLElement | null>, itemSelector: string, source: WatchSource) {
    const mm = gsap.matchMedia()

    const reveal = () => {
        if (!container.value) return

        const items = Array.from(container.value.querySelectorAll<HTMLElement>(itemSelector))
            .filter(item => !item.dataset.revealed)

        if (!items.length) return

        items.forEach(item => {
            item.dataset.revealed = 'true'
        })

        mm.add(NO_MOTION_PREFERENCE_QUERY, () => {
            gsap.set(items, {autoAlpha: 0, y: 30})

            ScrollTrigger.batch(items, {
                once: true,
                start: 'top 95%',
                onEnter: batch => gsap.to(batch, {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.7,
                    ease: MOTION_EASE,
                    stagger: 0.1,
                    overwrite: true,
                }),
            })
        })
    }

    onMounted(reveal)

    // deep: 1 — щоб помітити і заміну списку, і додані в нього елементи
    watch(source, reveal, {flush: 'post', deep: 1})

    onUnmounted(() => mm.revert())
}
