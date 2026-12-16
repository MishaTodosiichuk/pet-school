import {gsap, MOTION_DURATION, MOTION_EASE, MOTION_INOUT_EASE, MOTION_LEAVE_DURATION, motionDuration, PAGE_LEAVE_DURATION} from './useGsap'

type TransitionHook = (el: Element, done: () => void) => void

export type GsapTransitionHooks = {
    onEnter: TransitionHook
    onLeave: TransitionHook
}

export type GsapTransitionPreset = 'fade' | 'fadeUp' | 'slideX' | 'slideY' | 'pop' | 'collapse'

type PresetConfig = {
    hidden: gsap.TweenVars
    shown: gsap.TweenVars
    enterEase?: string
    enterDuration?: number
    leaveDuration?: number
    clearProps: string
}

const presets: Record<GsapTransitionPreset, PresetConfig> = {
    fade: {
        hidden: {autoAlpha: 0},
        shown: {autoAlpha: 1},
        clearProps: 'opacity,visibility',
    },
    // Зміна сторінки: вміст проявляється з невеликим підйомом. Фази дві (стара зникає, нова з'являється),
    // тому кожна коротша за звичайну, щоб перехід не затягувався
    fadeUp: {
        hidden: {autoAlpha: 0, y: 16},
        shown: {autoAlpha: 1, y: 0},
        enterDuration: 0.4,
        leaveDuration: PAGE_LEAVE_DURATION,
        clearProps: 'transform,opacity,visibility',
    },
    // Бічна панель виїжджає зліва
    slideX: {
        hidden: {xPercent: -100},
        shown: {xPercent: 0},
        enterDuration: 0.5,
        clearProps: 'transform',
    },
    // Sticky-панель з'являється згори
    slideY: {
        hidden: {yPercent: -100, autoAlpha: 0},
        shown: {yPercent: 0, autoAlpha: 1},
        clearProps: 'transform,opacity,visibility',
    },
    // Кнопка «вгору» вискакує з легким відскоком
    pop: {
        hidden: {autoAlpha: 0, scale: 0.5, y: 30},
        shown: {autoAlpha: 1, scale: 1, y: 0},
        enterEase: 'back.out(1.4)',
        enterDuration: 0.5,
        clearProps: 'transform,opacity,visibility',
    },
    // Розгортання по висоті: підменю бічного меню
    collapse: {
        hidden: {height: 0, autoAlpha: 0, overflow: 'hidden'},
        shown: {height: 'auto', autoAlpha: 1, overflow: 'hidden'},
        enterEase: MOTION_INOUT_EASE,
        clearProps: 'height,opacity,visibility,overflow',
    },
}

/**
 * JS-хуки для <Transition :css="false" v-bind="hooks">: появу й зникнення анімує GSAP.
 * Хуки працюють і з v-if, і з v-show; після анімації інлайн-стилі прибираються.
 */
export function useGsapTransition(preset: GsapTransitionPreset): GsapTransitionHooks {
    const config = presets[preset]

    const onEnter: TransitionHook = (el, done) => {
        gsap.fromTo(el, config.hidden, {
            ...config.shown,
            duration: motionDuration(config.enterDuration ?? MOTION_DURATION),
            ease: config.enterEase ?? MOTION_EASE,
            overwrite: true,
            clearProps: config.clearProps,
            onComplete: done,
        })
    }

    const onLeave: TransitionHook = (el, done) => {
        gsap.to(el, {
            ...config.hidden,
            duration: motionDuration(config.leaveDuration ?? MOTION_LEAVE_DURATION),
            ease: MOTION_INOUT_EASE,
            overwrite: true,
            onComplete: () => {
                gsap.set(el, {clearProps: config.clearProps})
                done()
            },
        })
    }

    return {onEnter, onLeave}
}
