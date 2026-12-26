import {onMounted, onUnmounted, watch, type Ref, type WatchSource} from 'vue'
import {gsap, ScrollTrigger, MOTION_EASE, NO_MOTION_PREFERENCE_QUERY} from './useGsap'

/**
 * Поява елементів списку, коли вони доходять до екрана.
 * source — сам список: після його зміни (нова сторінка, «Показати ще») обробляються лише нові елементи.
 * Прихований стан ставить JS, тож без JS або з «Зменшити рух» контент видно одразу.
 * Ховаємо через opacity, а не autoAlpha: visibility: hidden забирав би елемент у клавіатури й екранних читалок. Для друку
 * елементи з data-revealed показує стиль в App.vue.
 */
export function useReveal(container: Ref<HTMLElement | null>, itemSelector: string, source: WatchSource) {
    const mm = gsap.matchMedia()
    // Один контекст на компонент, поки рух не обмежено: у нього потрапляють прихований стан і тригери всіх викликів
    // reveal(), і при «Зменшити рух» чи розмонтуванні вони прибираються разом. З обмеженим рухом контексту немає
    let motionContext: gsap.Context | null = null
    // Тригери ще не показаних елементів: якщо елемент прибрали зі списку (інша сторінка пагінації) до появи на
    // екрані, його тригер інакше жив би до розмонтування компонента
    let triggers: ScrollTrigger[] = []

    mm.add(NO_MOTION_PREFERENCE_QUERY, (context) => {
        motionContext = context

        // Контекст відкочує свої тригери сам: список лише очищаємо
        return () => {
            motionContext = null
            triggers = []
        }
    })

    const reveal = () => {
        triggers = triggers.filter(trigger => {
            if (trigger.trigger?.isConnected) return true

            trigger.kill()

            return false
        })

        if (!container.value) return

        const items = Array.from(container.value.querySelectorAll<HTMLElement>(itemSelector))
            .filter(item => !item.dataset.revealed)

        if (!items.length) return

        items.forEach(item => {
            item.dataset.revealed = 'true'
        })

        motionContext?.add(() => {
            gsap.set(items, {opacity: 0, y: 30})

            triggers.push(...ScrollTrigger.batch(items, {
                once: true,
                start: 'top 95%',
                onEnter: (batch, batchTriggers) => {
                    // once-тригери після спрацювання вбивають себе самі: у списку лишаються лише ті, що чекають
                    triggers = triggers.filter(trigger => !batchTriggers.includes(trigger))

                    // onEnter спрацьовує пізніше, вже поза add(): твін додаємо в контекст явно, щоб і його
                    // відкочували «Зменшити рух» і розмонтування
                    motionContext?.add(() => {
                        gsap.to(batch, {
                            opacity: 1,
                            y: 0,
                            duration: 0.7,
                            ease: MOTION_EASE,
                            stagger: 0.1,
                            overwrite: true,
                        })
                    })
                },
            }))
        })
    }

    onMounted(reveal)

    // deep: 1 — щоб помітити і заміну списку, і додані в нього елементи
    watch(source, reveal, {flush: 'post', deep: 1})

    onUnmounted(() => mm.revert())
}
