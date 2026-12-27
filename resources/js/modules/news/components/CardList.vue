<script setup lang="ts">

import {ref} from "vue";
import {NewsType} from "@/modules/news/types/news";
import {useReveal} from "@/modules/app/composables";
import {EmptyState} from "@/modules/app/components";
import Card from "./Card.vue";

const props = withDefaults(defineProps<{
    news: NewsType[] | null,
    isFiltered?: boolean,
    isLoading?: boolean,
    isFailed?: boolean,
    headingTag?: 'h2' | 'h3'
}>(), {
    news: () => [],
    isFiltered: false,
    isLoading: false,
    isFailed: false,
    headingTag: 'h3',
})

const listRef = ref<HTMLElement | null>(null)

useReveal(listRef, 'article', () => props.news)

</script>

<template>
    <div v-if="news?.length" ref="listRef" class="news-list">
        <article
            v-for="item in news"
            :key="item.slug"
        >
            <Card :news="item" :heading-tag="headingTag"/>
            <div class="hr"></div>
        </article>
    </div>
    <!-- Поки новини вантажаться, блок лише тримає місце: без цього спершу блимало «Новин поки немає» -->
    <EmptyState v-else-if="isLoading"/>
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
