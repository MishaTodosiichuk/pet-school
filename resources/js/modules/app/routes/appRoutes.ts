import type { RouteRecordRaw } from 'vue-router'
import NotFound from '@/pages/NotFound.vue'

export const appRoutes: RouteRecordRaw[] = [
    {
        path: '/',
        name: 'home',
        component: () => import('@/pages/home/index.vue')
    },
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        // Без окремого файлу: якби він не завантажився, сторінка неіснуючого запису перезавантажувалася б без кінця
        component: NotFound,
        meta: {title: 'Сторінку не знайдено'},
    }
]
