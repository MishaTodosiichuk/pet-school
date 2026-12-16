import type {RouteLocationNormalizedLoaded, Router} from 'vue-router'

/**
 * Показує сторінку 404, лишаючи адресу в рядку браузера: запис (новину, сторінку меню) не знайдено або знято з
 * публікації.
 */
export const showNotFound = (router: Router, route: RouteLocationNormalizedLoaded) => {
    return router.replace({
        name: 'not-found',
        params: {pathMatch: route.path.substring(1).split('/')},
        query: route.query,
        hash: route.hash,
    })
}
