<script setup lang="ts">
import {TopNavbar} from "@/modules/menu/components";
import Skeleton from "@/modules/app/components/Skeleton.vue";
import {useGsapTransition} from "@/modules/app/composables/useGsapTransition";

const pageTransition = useGsapTransition('fadeUp');
</script>

<template>
    <div class="main-content">
        <TopNavbar/>
        <div class="main-content__block">
            <RouterView v-slot="{Component, route}">
                <!-- Обгортка дає один корінь: частина сторінок має кілька кореневих вузлів -->
                <Transition mode="out-in" :css="false" v-bind="pageTransition">
                    <div :key="route.path">
                        <component v-if="Component" :is="Component"/>
                        <!-- Перше відкриття сайту: код сторінки ще вантажиться -->
                        <Skeleton v-else class="flex flex-col gap-4 py-4">
                            <div class="h-9 w-1/2 rounded bg-gray-200"></div>
                            <div class="h-4 w-full rounded bg-gray-200"></div>
                            <div class="h-4 w-11/12 rounded bg-gray-200"></div>
                            <div class="h-4 w-2/3 rounded bg-gray-200"></div>
                        </Skeleton>
                    </div>
                </Transition>
            </RouterView>
        </div>
    </div>


</template>
