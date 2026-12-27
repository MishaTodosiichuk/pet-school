import { defineStore } from 'pinia'
import {useRequest} from '@/modules/app/composables'
import {MenuType, StaticMenuType} from "@/modules/menu/types";
import {apiMenus} from "@/modules/menu/api";

export const useMenuStore = defineStore('menus', {
    state: () => ({
        menus: [] as MenuType[],
        staticMenu: [
            { title: 'Головна', link: '/' },
            { title: 'Новини', link: '/news' },
            { title: 'Фотогалерея', link: '/gallery' },
            { title: 'Контакти', link: '/contacts' }
        ] as StaticMenuType[],
        isSideMenuOpen: false,
        isLoading: false
    }),

    getters: {
        // Пункт верхнього рівня, у якому лежить сторінка; сторінка верхнього рівня розділу не має
        sectionOf: (state) => (slug: string) => state.menus.find(menu => menu.children?.some(child => child.slug === slug)),
    },

    actions: {
        openSideMenu() {
            this.isSideMenuOpen = true
        },

        closeSideMenu() {
            this.isSideMenuOpen = false
        },

        // Меню показують і бічна панель, і модальне бічне меню: завантажуємо один раз на сеанс, а не з кожним
        // їх монтуванням
        async getMenus() {
            if (this.menus.length || this.isLoading) return

            this.isLoading = true

            const res = await useRequest(apiMenus.getMenus(), 'Помилка завантаження меню:')

            this.menus = res?.data ?? []
            this.isLoading = false
        }
    },
})

