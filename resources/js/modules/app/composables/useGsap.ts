import {gsap} from 'gsap'
import {ScrollToPlugin} from 'gsap/ScrollToPlugin'

// Єдине місце підключення GSAP: плагін реєструється один раз, решта коду імпортує gsap звідси
gsap.registerPlugin(ScrollToPlugin)

// Поява трохи довша за зникнення: елемент м'яко «доїжджає» (power3.out), а прибирається без затримки
export const MOTION_DURATION = 0.45
export const MOTION_LEAVE_DURATION = 0.35
export const MOTION_EASE = 'power3.out'
// Симетрична плавність для зміни висоти та прокрутки: без ривка на старті й на фініші
export const MOTION_INOUT_EASE = 'power2.inOut'
// Зникнення старої сторінки під час переходу між маршрутами; на нього чекає й відновлення прокрутки в роутері
export const PAGE_LEAVE_DURATION = 0.25

export const REDUCED_MOTION_QUERY = '(prefers-reduced-motion: reduce)'
export const NO_MOTION_PREFERENCE_QUERY = '(prefers-reduced-motion: no-preference)'

export const isReducedMotion = (): boolean => window.matchMedia(REDUCED_MOTION_QUERY).matches

// Користувач, який просить зменшити рух, отримує зміну стану без анімації
export const motionDuration = (duration = MOTION_DURATION): number => isReducedMotion() ? 0 : duration

export {gsap}
