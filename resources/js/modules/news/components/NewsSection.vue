<script setup lang="ts">
import {NewsType} from "@/modules/news/types/news";
import {BaseSection} from "@/modules/app/components";
import CardList from "./CardList.vue";

withDefaults(defineProps<{
    withTitle?: boolean,
    isFiltered?: boolean,
    isLoading?: boolean,
    isAppending?: boolean,
    skeletonCount?: number,
    isFailed?: boolean,
    news: NewsType[] | null
}>(), {
    withTitle: true,
    isFiltered: false,
    isLoading: false,
    isAppending: false,
    skeletonCount: 10,
    isFailed: false,
})
</script>

<template>
    <BaseSection>
        <h2 v-if="withTitle" class="heading-line">Новини</h2>
        <CardList
            :news="news"
            :is-filtered="isFiltered"
            :is-loading="isLoading"
            :is-appending="isAppending"
            :skeleton-count="skeletonCount"
            :is-failed="isFailed"
            :heading-tag="withTitle ? 'h3' : 'h2'"
        />
        <RouterLink v-if="withTitle" :to="{ name: 'news' }" class="el-button el-button--warning">
            <span>Переглянути усі</span>
        </RouterLink>
    </BaseSection>
</template>
