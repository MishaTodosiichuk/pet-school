import { createRouter, createWebHistory, START_LOCATION, type RouteRecordRaw } from 'vue-router';
import {appRoutes} from "@/modules/app/routes";
import {newsRoutes} from "@/modules/news/routes";
import {galleryRoutes} from "@/modules/gallery/routes";
import {contactRoutes} from "@/modules/contact/routes";
import {infoPageRoutes} from "@/modules/infoPage/routes";
import {isPendingNavigation, setPageTitle, trackPendingNavigation} from "@/modules/app/utils";
import {motionDuration, PAGE_LEAVE_DURATION} from "@/modules/app/composables/useGsap";
import {scrollToTop} from "@/modules/app/composables/useScrollTo";

declare module 'vue-router' {
    interface RouteMeta {
        // Назва сторінки для вкладки браузера; немає — сторінка задає її сама
        title?: string
    }
}

const routes: RouteRecordRaw[] = [
    ...appRoutes,
    ...newsRoutes,
    ...galleryRoutes,
    ...contactRoutes,
    ...infoPageRoutes,
];

const router = createRouter({
    history: createWebHistory('/'),
    routes,
    scrollBehavior(to, from, savedPosition) {
        // Перезавантаження: роутер підставляє позицію до оновлення, але контент ще вантажиться
        // і сторінка коротка, тож позиція відновлюється неточно. Нова сторінка відкривається згори
        if (from === START_LOCATION) {
            return {top: 0};
        }

        // «Назад/вперед»: нова сторінка з'являється лише після зникнення старої, до того документ ще короткий
        // і позицію було б обрізано. Тому відновлюємо її після цієї фази переходу
        if (savedPosition) {
            return new Promise((resolve) => {
                setTimeout(() => resolve(savedPosition), motionDuration(PAGE_LEAVE_DURATION) * 1000);
            });
        }

        // Якір у тексті сторінки: до нього вже прокрутив браузер
        if (to.hash && to.path === from.path) {
            return false;
        }

        // Нова сторінка: плавно вгору через GSAP, роутер сам не прокручує
        scrollToTop();

        return false;
    }
});

trackPendingNavigation(router);

// Після деплою файлів старої збірки вже немає, і в давно відкритій вкладці чанк сторінки не завантажується: відкриваємо
// адресу звичайним переходом, з новою збіркою. Перше відкриття не повторюємо, щоб не зациклитись,
// а збій сторінки, від якої відвідувач уже відмовився, не перериває його нового вибору
router.onError((error, to, from) => {
    if (isPendingNavigation(to) && from !== START_LOCATION) window.location.assign(to.fullPath);
});

// Повторний чи скасований перехід, зміна лише query або hash сторінку не міняють: назву, яку вона задала сама, лишаємо
router.afterEach((to, from, failure) => {
    if (!failure && (to.meta.title || to.path !== from.path)) setPageTitle(to.meta.title);
});

export default router;
