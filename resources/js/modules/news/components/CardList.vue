<script setup lang="ts">

import {computed, ref} from "vue";
import {NewsType} from "@/modules/news/types/news";
import {useReveal} from "@/modules/app/composables";
import {EmptyState} from "@/modules/app/components";
import Card from "./Card.vue";
import CardSkeleton from "./CardSkeleton.vue";

const props = withDefaults(defineProps<{
    news: NewsType[] | null,
    isFiltered?: boolean,
    isLoading?: boolean,
    // Довантаження: скелетони йдуть після наявних новин, а не замість них
    isAppending?: boolean,
    skeletonCount?: number,
    isFailed?: boolean,
    headingTag?: 'h2' | 'h3'
}>(), {
    news: () => [],
    isFiltered: false,
    isLoading: false,
    isAppending: false,
    skeletonCount: 10,
    isFailed: false,
    headingTag: 'h3',
})

const listRef = ref<HTMLElement | null>(null)

const isReplacing = computed(() => props.isLoading && !props.isAppending)

// Поки замість списку скелетони, карток немає: після них список обробляється заново
useReveal(listRef, 'article', () => isReplacing.value ? null : props.news)

</script>

<template>
    <div v-if="isReplacing" class="news-list">
        <div v-for="index in skeletonCount" :key="index">
            <CardSkeleton/>
            <div class="hr"></div>
        </div>
    </div>
    <div v-else-if="news?.length" ref="listRef" class="news-list">
        <article
            v-for="item in news"
            :key="item.slug"
        >
            <Card :news="item" :heading-tag="headingTag"/>
            <div class="hr"></div>
        </article>
        <template v-if="isLoading">
            <div v-for="index in skeletonCount" :key="`skeleton-${index}`">
                <CardSkeleton/>
                <div class="hr"></div>
            </div>
        </template>
    </div>
    <EmptyState v-else-if="isFailed" title="Не вдалося завантажити новини" text="Спробуйте оновити сторінку"/>
    <EmptyState
        v-else-if="isFiltered"
        title="Нам шкода, за заданими датами нічого не знайдено :("
        text="Спробуйте змінити фільтр"
    />
    <EmptyState v-else title="Новин поки немає"/>
</template>

<style scoped lang="scss">

.news-list {
    display: flex;
    flex-direction: column;

    .hr {
        margin: $space-5 0;
        height: 1px;
        background: $color-gray-300;

        @media (max-width: $breakpoint-md) {
            margin: $space-3 0;
        }
    }
}
</style>
