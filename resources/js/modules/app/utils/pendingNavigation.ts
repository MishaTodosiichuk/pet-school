import {isNavigationFailure, NavigationFailureType, type RouteLocationNormalized, type Router} from 'vue-router'

let pending: RouteLocationNormalized | null = null

/** Запам'ятовує останній вибраний перехід, доки він не завершиться. */
export const trackPendingNavigation = (router: Router) => {
    router.beforeEach((to) => {
        pending = to
    })
    router.afterEach((_to, _from, failure) => {
        // Скасований перехід уже замінив новіший
        if (!isNavigationFailure(failure, NavigationFailureType.cancelled)) pending = null
    })
}

/** Чи цей перехід досі очікується: код сторінки, від якої відвідувач відмовився, теж може не завантажитися. */
export const isPendingNavigation = (to: RouteLocationNormalized): boolean => to === pending

/** Чи відвідувач уже вибрав іншу сторінку, код якої ще вантажиться. */
export const hasPendingNavigation = (): boolean => pending !== null
