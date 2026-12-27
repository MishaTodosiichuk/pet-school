import {onMounted, onUnmounted, watch, type Ref, type WatchSource} from 'vue'
import {gsap, MOTION_EASE, NO_MOTION_PREFERENCE_QUERY} from './useGsap'

/**
 * Поява елементів списку, коли вони доходять до екрана.
 * source — сам список: після його зміни (нова сторінка, «Показати ще») обробляються лише нові елементи.
 * Прихований стан ставить JS, тож без JS або з «Зменшити рух» контент видно одразу.
 * Ховаємо через opacity, а не autoAlpha: visibility: hidden забирав би елемент у клавіатури й екранних читалок. Для друку
 * елементи з data-revealed показує стиль в App.vue.
 * За появою на екрані стежить IntersectionObserver, а не ScrollTrigger: той запам'ятовує позиції наперед, а висота
 * списку потім змінюється (згортається текст блоків, довантажуються фото), і нижні елементи лишалися б невидимими.
 */
export function useReveal(container: Ref<HTMLElement | null>, itemSelector: string, source: WatchSource) {
    const mm = gsap.matchMedia()
    // Контекст і спостерігач існують, поки рух не обмежено: при «Зменшити рух» чи розмонтуванні прихований стан
    // відкочується, а спостереження припиняється
    let motionContext: gsap.Context | null = null
    let observer: IntersectionObserver | null = null

    const show = (items: Element[]) => {
        // Спрацьовує пізніше, вже поза add(): твін додаємо в контекст явно, щоб відкочувався і він
        motionContext?.add(() => {
            gsap.to(items, {
                opacity: 1,
                y: 0,
                duration: 0.7,
                ease: MOTION_EASE,
                stagger: 0.1,
                overwrite: true,
            })
        })
    }

    mm.add(NO_MOTION_PREFERENCE_QUERY, (context) => {
        motionContext = context
        observer = new IntersectionObserver((entries) => {
            const visible = entries.filter(entry => entry.isIntersecting).map(entry => entry.target)

            if (!visible.length) return

            visible.forEach(item => observer?.unobserve(item))
            show(visible)
        }, {
            // Елемент з'являється, щойно його верх піднявся на 5% від нижнього краю екрана
            rootMargin: '0px 0px -5% 0px',
        })

        return () => {
            observer?.disconnect()
            observer = null
            motionContext = null
        }
    })

    const reveal = () => {
        if (!container.value) return

        const items = Array.from(container.value.querySelectorAll<HTMLElement>(itemSelector))
            .filter(item => !item.dataset.revealed)

        if (!items.length) return

        items.forEach(item => {
            item.dataset.revealed = 'true'
        })

        motionContext?.add(() => {
            gsap.set(items, {opacity: 0, y: 30})
        })

        items.forEach(item => observer?.observe(item))
    }

    onMounted(reveal)

    // deep: 1 — щоб помітити і заміну списку, і додані в нього елементи
    watch(source, reveal, {flush: 'post', deep: 1})

    onUnmounted(() => mm.revert())
}
