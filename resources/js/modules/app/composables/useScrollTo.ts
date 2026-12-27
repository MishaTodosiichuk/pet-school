import {gsap, MOTION_INOUT_EASE, motionDuration} from './useGsap'

// Плавна прокрутка до початку сторінки. Без autoKill: під час зміни сторінки документ коротшає, браузер сам
// зсуває прокрутку, і GSAP сприйняв би це як втручання користувача та зупинив анімацію на півдорозі.
// Проміс завершується, коли прокрутка дійшла до верху або її перервала інша (наприклад, новий клік пагінації)
export const scrollToTop = (): Promise<void> => {
    if (window.scrollY === 0) {
        return Promise.resolve()
    }

    return new Promise(resolve => {
        gsap.to(window, {
            scrollTo: {y: 0},
            duration: motionDuration(0.8),
            ease: MOTION_INOUT_EASE,
            overwrite: true,
            onComplete: resolve,
            onInterrupt: resolve,
        })
    })
}
