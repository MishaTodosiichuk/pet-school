<script setup lang="ts">
import {onUnmounted, ref, watch} from 'vue';
import {useRoute} from 'vue-router';
import {storeToRefs} from "pinia";
import Organization from "@/modules/app/components/Organization.vue";
import FaIcon from "@/modules/app/components/FaIcon.vue";
import {useGsapTransition} from "@/modules/app/composables/useGsapTransition";
import {useModalLock} from "@/modules/app/composables/useModalLock";
import {useMenuStore} from "@/modules/menu/stores";
import List from "./List.vue";

const menuStore = useMenuStore();
const {isSideMenuOpen} = storeToRefs(menuStore);
const closeMenu = () => menuStore.closeSideMenu();

const overlayTransition = useGsapTransition('fade');
const panelTransition = useGsapTransition('slideX');

const route = useRoute();
const panelRef = ref<HTMLElement | null>(null);

// Блокує прокрутку сторінки, поки меню відкрите, закриває його на Escape і тримає в ньому фокус
const {focusModal} = useModalLock(isSideMenuOpen, closeMenu, panelRef);

// Панель на телефоні закриває весь екран: після переходу (зокрема «Назад») нова сторінка лишалась би під нею
watch(() => route.fullPath, closeMenu);

// Клік по пункту вже відкритої сторінки маршрут не змінює, тож закриваємо й за самим кліком по посиланню
const handleBodyClick = (event: MouseEvent) => {
    if (event.target instanceof Element && event.target.closest('a')) closeMenu();
};

onUnmounted(() => {
    menuStore.closeSideMenu();
});
</script>

<template>
    <div class="side-menu-container">
        <Transition :css="false" v-bind="overlayTransition">
            <div v-if="isSideMenuOpen" class="side-menu-overlay" @click="closeMenu"></div>
        </Transition>

        <Transition :css="false" v-bind="panelTransition" @after-enter="focusModal">
            <div
                v-if="isSideMenuOpen"
                ref="panelRef"
                class="side-menu-content"
                role="dialog"
                aria-modal="true"
                aria-label="Меню навігації"
                tabindex="-1"
            >
                <div class="side-menu-content__header">
                    <span class="side-menu-content__title">Меню навігації</span>
                    <button type="button" class="side-menu-content__close" aria-label="Закрити меню" @click="closeMenu">
                        <FaIcon name="times"/>
                    </button>
                </div>

                <div class="side-menu-content__body" @click="handleBodyClick">
                    <List />
                    <Organization class="mob"/>
                </div>
            </div>
        </Transition>
    </div>
</template>

<style scoped lang="scss">
.side-menu-container {
    z-index: 2000;
}

.side-menu-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1001;
    backdrop-filter: blur(2px);
}

.side-menu-content {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    max-width: 30%;
    // dvh, а не vh: 100vh у мобільному браузері не враховує його панелей, і низ вікна ховався б під ними
    height: 100dvh;
    background: $color-white;
    z-index: 1002;
    display: flex;
    flex-direction: column;
    box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
    outline: none;

    @media (max-width: $breakpoint-lg) {
        max-width: 100%;
    }

    &__header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: $space-4 $space-6;
        background: $color-primary;
        color: white;
    }

    &__title {
        font-family: $font-heading;
        font-weight: 600;
        font-size: $font-size-lg;
    }

    &__close {
        background: none;
        border: none;
        color: white;
        font-size: $font-size-2xl;
        cursor: pointer;
        transition: 0.3s ease;

        &:hover {
            opacity: 0.7;
            transform: rotate(90deg);
        }
    }

    &__body {
        flex: 1;
        overflow-y: auto;
        padding: $space-4 0;

        &::-webkit-scrollbar {
            width: 6px;
        }

        &::-webkit-scrollbar-thumb {
            background: $color-gray-700;
            border-radius: 10px;
        }
    }
}
</style>
