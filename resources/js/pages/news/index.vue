<script setup lang="ts">
import {storeToRefs} from "pinia";
import {onMounted} from "vue";
import {useNewsStore} from "@/modules/news/stores";
import {NewsSection} from "@/modules/news/components";
import {BaseSection, Datepicker, Pagination} from "@/modules/app/components";

const newsStore = useNewsStore()

const {news, isLoading} = storeToRefs(newsStore)

// Без dates (пагінація, «Показати ще») стор лишає обраний період; null — скидає фільтр
const fetchNews = async (page = 1, append = false, dates?: string[] | null) => {
    await newsStore.getNews(page, append, dates)
}

// Пагінація: період не змінюється, а нові записи застосовуються після applyAfter (прокрутки вгору)
const fetchNewsPage = async (page: number, append: boolean, applyAfter?: Promise<void>) => {
    await newsStore.getNews(page, append, undefined, applyAfter)
}

onMounted(async () => {
    // Datepicker на новій сторінці порожній, тож і фільтр стору скидаємо
    await fetchNews(1, false, null)
})
</script>

<template>
    <BaseSection>
        <h1 class="heading-line">Новини</h1>
        <Datepicker
            :fetch-data="fetchNews"
        />
        <NewsSection
            :with-title="false"
            :is-filtered="!!newsStore.filters.dates?.length"
            :is-loading="isLoading"
            :news="news"
        />
        <Pagination
            :meta="newsStore.meta"
            :fetch-data="fetchNewsPage"
        />
    </BaseSection>
</template>
