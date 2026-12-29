<script setup lang="ts">
import {TopNavbar} from "@/modules/menu/components";
import EmptyState from "@/modules/app/components/EmptyState.vue";
import Skeleton from "@/modules/app/components/Skeleton.vue";
import SkeletonLines from "@/modules/app/components/SkeletonLines.vue";
import {useGsapTransition} from "@/modules/app/composables/useGsapTransition";
import {usePageLoading} from "@/modules/app/composables/usePageLoading";

const pageTransition = useGsapTransition('fadeUp');
const {isPageLoading, isLoadFailed} = usePageLoading();
</script>

<template>
    <div class="main-content">
        <TopNavbar/>
        <div class="main-content__block">
            <RouterView v-slot="{Component, route}">
                <!-- Обгортка дає один корінь: частина сторінок має кілька кореневих вузлів -->
                <Transition mode="out-in" :css="false" v-bind="pageTransition">
                    <div :key="route.path" class="relative">
                        <component v-if="Component" :is="Component"/>
                        <EmptyState
                            v-else-if="isLoadFailed"
                            title-tag="h1"
                            title="Не вдалося завантажити сторінку"
                            text="Спробуйте оновити сторінку"
                        />
                        <!-- Код сторінки ще вантажиться. Під час переходу скелетон накриває стару сторінку, а не замінює
                             її: роутер запам'ятовує прокрутку для «Назад» в кінці завантаження, і коротша сторінка її
                             зіпсувала б. sticky: скелетон видно й на прокрученій сторінці, нижче закріпленого меню -->
                        <div
                            v-if="isPageLoading || (!Component && !isLoadFailed)"
                            :class="{'absolute inset-0 z-20 bg-white': Component}"
                        >
                            <Skeleton class="sticky top-24 flex flex-col gap-4 py-4">
                                <div class="h-9 w-1/2 rounded bg-gray-200"></div>
                                <SkeletonLines/>
                            </Skeleton>
                        </div>
                    </div>
                </Transition>
            </RouterView>
        </div>
    </div>


</template>
