<script setup lang="ts">

import {ref} from "vue";
import {NewsType} from "@/modules/news/types/news";
import {useReveal} from "@/modules/app/composables";
import Card from "./Card.vue";

const props = withDefaults(defineProps<{
    news: NewsType[] | null,
    isFiltered?: boolean,
    isLoading?: boolean,
    headingTag?: 'h2' | 'h3'
}>(), {
    news: () => [],
    isFiltered: false,
    isLoading: false,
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
    <div v-else class="unfounded-block">
        <!-- Поки новини вантажаться, блок лише тримає місце: без цього спершу блимало «Новин поки немає» -->
        <div v-if="isLoading" class="unfounded-content"></div>
        <div v-else-if="isFiltered" class="unfounded-content">
            <p>Нам шкода, за заданими датами нічого не знайдено :(</p>
            <span>Спробуйте змінити фільтр</span>
        </div>
        <div v-else class="unfounded-content">
            <p>Новин поки немає</p>
        </div>
    </div>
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
.unfounded-block {
    display: flex;
    justify-content: center;
    align-items: center;
    text-align: center;
    min-height: 300px;
    width: 100%;
    font-family: $font-main;
    font-size: $font-size-xl;
    font-weight: 600;
    color: $color-gray-500;

    .unfounded-content {
        display: flex;
        flex-direction: column;
        gap: $space-4;
    }

    span {
        font-size: $font-size-md;
        font-weight: normal;
        color: $color-gray-400;
    }
}
</style>
