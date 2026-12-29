<script setup lang="ts">
import {storeToRefs} from "pinia";
import {computed} from "vue";
import {useNewsStore} from "@/modules/news/stores";
import {NewsSection} from "@/modules/news/components";
import type {LoadErrorType} from "@/modules/app/types";
import {useNotify} from "@/modules/app/composables";
import {BaseSection, Breadcrumbs, Datepicker, Pagination} from "@/modules/app/components";

const newsStore = useNewsStore()
const {errorNotify} = useNotify()

const {news, meta, isLoading, isAppending, newsError} = storeToRefs(newsStore)

// Скелетонів стільки, скільки новин очікується: «Показати ще» на останній сторінці додає менше
const skeletonCount = computed(() => {
    if (!meta.value) return 10

    const {total, per_page, current_page} = meta.value

    return isAppending.value ? Math.min(per_page, Math.max(total - current_page * per_page, 0)) : per_page
})

// Збій на порожньому списку показує сам список; якщо ж новини вже є, вони лишаються, а про збій каже сповіщення
const notifyIfFailed = (error: LoadErrorType | null) => {
    if (error && news.value.length) {
        errorNotify('Не вдалося завантажити новини. Спробуйте ще раз.')
    }
}

// Без dates (пагінація, «Показати ще») стор лишає обраний період; null — скидає фільтр
const fetchNews = async (page = 1, append = false, dates?: string[] | null) => {
    notifyIfFailed(await newsStore.getNews(page, append, dates))
}

// Пагінація: період не змінюється, а нові записи застосовуються після applyAfter (прокрутки вгору)
const fetchNewsPage = async (page: number, append: boolean, applyAfter?: Promise<void>) => {
    notifyIfFailed(await newsStore.getNews(page, append, undefined, applyAfter))
}

// Datepicker на новій сторінці порожній, тож скидаємо й фільтр з новинами попереднього перегляду: після збою вони
// лишилися б на екрані. Ще в setup: стор синхронно вмикає isLoading, тож перший рендер уже зі скелетонами
newsStore.$reset()
fetchNews(1, false, null)
</script>

<template>
    <Breadcrumbs :items="[{title: 'Новини'}]"/>
    <BaseSection>
        <h1 class="heading-line">Новини</h1>
        <Datepicker
            :fetch-data="fetchNews"
        />
        <NewsSection
            :with-title="false"
            :is-filtered="!!newsStore.filters.dates?.length"
            :is-loading="isLoading"
            :is-appending="isAppending"
            :skeleton-count="skeletonCount"
            :is-failed="!!newsError"
            :news="news"
        />
        <Pagination
            :meta="meta"
            :is-loading="isLoading"
            :fetch-data="fetchNewsPage"
        />
    </BaseSection>
</template>
