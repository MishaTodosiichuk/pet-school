<script setup lang="ts">
import {onUnmounted, ref} from "vue";
import {useRouter} from "vue-router";
import {TopNavbar} from "@/modules/menu/components";
import EmptyState from "@/modules/app/components/EmptyState.vue";
import Skeleton from "@/modules/app/components/Skeleton.vue";
import SkeletonLines from "@/modules/app/components/SkeletonLines.vue";
import {useGsapTransition} from "@/modules/app/composables/useGsapTransition";

const pageTransition = useGsapTransition('fadeUp');

// Код першої сторінки не завантажився (обрив зв'язку): роутер перше відкриття не повторює, тож без повідомлення
// скелетон лишився б назавжди
const isLoadFailed = ref(false);

onUnmounted(useRouter().onError(() => {
    isLoadFailed.value = true;
}));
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
                        <EmptyState
                            v-else-if="isLoadFailed"
                            title-tag="h1"
                            title="Не вдалося завантажити сторінку"
                            text="Спробуйте оновити сторінку"
                        />
                        <!-- Перше відкриття сайту: код сторінки ще вантажиться -->
                        <Skeleton v-else class="flex flex-col gap-4 py-4">
                            <div class="h-9 w-1/2 rounded bg-gray-200"></div>
                            <SkeletonLines/>
                        </Skeleton>
                    </div>
                </Transition>
            </RouterView>
        </div>
    </div>


</template>
