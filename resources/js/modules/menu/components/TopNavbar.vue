<script setup lang="ts">

import {useRoute} from "vue-router";
import {useMenuStore} from "@/modules/menu/stores/menuStore";
import {storeToRefs} from "pinia";
import FaIcon from "@/modules/app/components/FaIcon.vue";

// sticky — копія навбару у FixedMainMenu: без бургера (він є у самій панелі) і без id,
// бо за id="main-navigate" FixedMainMenu відстежує основний навбар
withDefaults(defineProps<{
    sticky?: boolean
}>(), {
    sticky: false,
})

const route = useRoute()

const menuStore = useMenuStore()

const {staticMenu} = storeToRefs(menuStore);

</script>

<template>
    <nav class="navbar-menu" aria-label="Основна навігація" :id="sticky ? undefined : 'main-navigate'">
        <!-- Планшет: бічного меню ще немає, а sticky-панель з'являється лише після прокрутки -->
        <button
            v-if="!sticky"
            type="button"
            class="navbar-menu__burger"
            aria-label="Відкрити меню"
            @click="menuStore.openSideMenu()"
        >
            <FaIcon name="bars"/>
        </button>
        <ul class="navbar-menu__list">
            <li
                v-for="(menu, index) in staticMenu"
                :key="index"
                class="navbar-menu__list-item"
                :class="{ 'active': route.path === menu.link }"
            >
                <RouterLink :to="menu.link">
                    {{ menu.title }}
                </RouterLink>
            </li>
        </ul>
    </nav>
</template>

<style scoped lang="scss">
.main-content {
    .navbar-menu {
        @media (max-width: $breakpoint-md) {
            display: none;
        }
    }
}
.navbar-menu {
    background: $color-primary;
    padding: 0 $space-8;
    width: 100%;
    height: 60px;
    display: flex;

    @media (max-width: $breakpoint-lg) {
        border-radius: 4px;
        padding: 0 $space-4;
    }

    &__burger {
        display: none;
        align-items: center;
        margin-right: $space-6;
        background: none;
        border: none;
        font-size: 1.75rem;
        color: white;
        cursor: pointer;
        transition: color 0.3s ease;

        &:hover {
            color: $color-gray-400;
        }

        @media (max-width: $breakpoint-lg) {
            display: flex;
        }
    }

    &__list {
        height: 100%;
        width: 100%;
        display: flex;
        align-items: center;
        gap: $space-6;
        color: white;
        list-style: none;
        margin: 0;
        padding: 0;
        text-transform: uppercase;
        font-family: $font-main;
        font-weight: normal;
        font-size: clamp(0.875rem, 1.4vw + 0rem, 1.25rem);

        @media (max-width: $breakpoint-lg) {
            font-size: clamp(1rem, 1.6vw + 0.3rem, 1.25rem);
        }

        @media (max-width: $breakpoint-md) {
            width: 100%;
            gap: $space-3;
        }

        &-item {
            display: flex;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 2px solid transparent;
            white-space: nowrap;

            &:hover, &.active {
                color: $color-accent;
            }

            &.active {
                color: $color-accent;
                border-bottom-color: $color-accent;
            }
        }
    }
}
</style>
