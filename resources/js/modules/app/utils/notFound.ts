import {hasPendingNavigation} from './pendingNavigation'
import type {RouteLocationNormalizedLoaded, Router} from 'vue-router'

// route.path уже закодований, а роутер кодує params сам: без розкодування кирилиця кодувалася б двічі. Некоректну
// послідовність (%E0%A4) лишаємо як є
const decodeSegment = (segment: string): string => {
    try {
        return decodeURIComponent(segment)
    } catch {
        return segment
    }
}

/**
 * Показує сторінку 404, лишаючи адресу в рядку браузера: запис (новину, сторінку меню) не знайдено або знято з
 * публікації.
 */
export const showNotFound = (router: Router, route: RouteLocationNormalizedLoaded) => {
    // Відвідувач уже вибрав іншу сторінку, її код ще вантажиться: replace скасував би цей вибір
    if (hasPendingNavigation()) return

    return router.replace({
        name: 'not-found',
        params: {pathMatch: route.path.substring(1).split('/').map(decodeSegment)},
        query: route.query,
        hash: route.hash,
    })
}
