<script setup lang="ts">
import Card from "./Card.vue";
import {ref, provide} from "vue";
import {storeToRefs} from "pinia";
import {useMenuStore} from "@/modules/menu/stores";
import Skeleton from "@/modules/app/components/Skeleton.vue";
import {useGsapTransition} from "@/modules/app/composables/useGsapTransition";

const menuStore = useMenuStore();
const {menus, isLoading} = storeToRefs(menuStore);

const activeParentSlug = ref<string | null>(null);

const toggleParent = (slug: string) => {
    activeParentSlug.value = activeParentSlug.value === slug ? null : slug;
};

provide("activeParentSlug", activeParentSlug);
provide("toggleParent", toggleParent);

const {onEnter} = useGsapTransition("fade");

// Ще в setup: стор синхронно вмикає isLoading, тож перший рендер уже зі скелетоном
menuStore.getMenus();
</script>

<template>
    <nav aria-label="Бічне меню">
        <Transition :css="false" @enter="onEnter">
            <Skeleton v-if="isLoading && !menus.length" class="sidebar-menu__list sidebar-menu__list--loading">
                <div v-for="row in 16" :key="row" class="flex h-[41px] items-center border-b border-gray-200">
                    <div class="h-4 rounded bg-gray-200" :class="row % 3 ? 'w-3/4' : 'w-1/2'"></div>
                </div>
            </Skeleton>
            <ul v-else class="sidebar-menu__list">
                <template v-for="menu in menus" :key="menu?.slug">
                    <Card :menu="menu"/>
                </template>
            </ul>
        </Transition>
    </nav>
</template>

<style scoped lang="scss">
.sidebar-menu {
    &__list {
        display: flex;
        flex-direction: column;
        background: $color-white;
        padding: $space-2 $space-4 $space-6;
        list-style: none;
        overflow: hidden;

        // Поки меню вантажиться, список тримає висоту, близьку до звичайної (~16 пунктів): інакше розклад і логотипи
        // організацій під ним стрибали після відповіді API (CLS)
        &--loading {
            min-height: 720px;
        }
    }
}
</style>
