import { defineStore } from 'pinia'
import {useRequest} from '@/modules/app/composables'
import {MenuType, StaticMenuType} from "@/modules/menu/types";
import {apiMenus} from "@/modules/menu/api";

export const useMenuStore = defineStore('menus', {
    state: () => ({
        menus: [] as MenuType[],
        staticMenu: [
            { title: 'Головна', link: '/' },
            { title: 'Оголошення', link: '/news' },
            { title: 'Фотогалерея', link: '/gallery' },
            { title: 'Контакти', link: '/contacts' }
        ] as StaticMenuType[],
        isSideMenuOpen: false,
        isLoading: false
    }),

    getters: {},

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

