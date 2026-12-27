<script setup lang="ts">
import {storeToRefs} from "pinia";
import {onMounted} from "vue";
import {useNewsStore} from "@/modules/news/stores";
import {NewsSection} from "@/modules/news/components";
import {useNotify} from "@/modules/app/composables";
import {BaseSection, Breadcrumbs, Datepicker, Pagination} from "@/modules/app/components";

const newsStore = useNewsStore()
const {errorNotify} = useNotify()

const {news, isLoading, newsError} = storeToRefs(newsStore)

// Збій на порожньому списку показує сам список; якщо ж новини вже є, вони лишаються, а про збій каже сповіщення
const notifyIfFailed = () => {
    if (newsError.value && news.value.length) {
        errorNotify('Не вдалося завантажити новини. Спробуйте ще раз.')
    }
}

// Без dates (пагінація, «Показати ще») стор лишає обраний період; null — скидає фільтр
const fetchNews = async (page = 1, append = false, dates?: string[] | null) => {
    await newsStore.getNews(page, append, dates)
    notifyIfFailed()
}

// Пагінація: період не змінюється, а нові записи застосовуються після applyAfter (прокрутки вгору)
const fetchNewsPage = async (page: number, append: boolean, applyAfter?: Promise<void>) => {
    await newsStore.getNews(page, append, undefined, applyAfter)
    notifyIfFailed()
}

onMounted(async () => {
    // Datepicker на новій сторінці порожній, тож і фільтр стору скидаємо
    await fetchNews(1, false, null)
})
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
            :is-failed="!!newsError"
            :news="news"
        />
        <Pagination
            :meta="newsStore.meta"
            :fetch-data="fetchNewsPage"
        />
    </BaseSection>
</template>
