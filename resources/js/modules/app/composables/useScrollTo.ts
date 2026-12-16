import {gsap, MOTION_INOUT_EASE, motionDuration} from './useGsap'

// Плавна прокрутка до початку сторінки. Без autoKill: під час зміни сторінки документ коротшає, браузер сам
// зсуває прокрутку, і GSAP сприйняв би це як втручання користувача та зупинив анімацію на півдорозі
export const scrollToTop = () => {
    gsap.to(window, {
        scrollTo: {y: 0},
        duration: motionDuration(0.8),
        ease: MOTION_INOUT_EASE,
        overwrite: true,
    })
}
