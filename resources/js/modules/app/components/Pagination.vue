<script setup lang="ts">
import {ElConfigProvider, ElPagination} from 'element-plus'
import 'element-plus/es/components/pagination/style/css'
import {elementLocale} from '@/modules/app/utils/elementLocale'
import {MetaType} from "@/modules/app/types";
import {scrollToTop} from "@/modules/app/composables";

const props = withDefaults(defineProps<{
    meta: MetaType | null
    isLoading?: boolean
    // applyAfter — дані застосовуються лише після нього, хоч запит іде одразу
    fetchData: (page: number, append: boolean, applyAfter?: Promise<void>) => Promise<void>
}>(), {
    meta: null,
    isLoading: false,
})
// Запит і прокрутка вгору йдуть паралельно, а нові записи рендеряться лише після прокрутки: інакше вони з'являлися б,
// поки сторінка ще внизу, точку появи всіх уже пройдено, і анімація відпрацьовувала б невидимо для користувача
const handlePageChange = async (page: number) => {
    // Новий період стор запам'ятовує лише разом з новинами: клік до відповіді пішов би зі старим і скасував би фільтр
    if (props.isLoading) return

    await props.fetchData(page, false, scrollToTop())
}

const loadMore = async () => {
    // Повторний клік, поки новини вантажаться, надіслав би той самий запит ще раз
    if (!props.meta || props.isLoading) return

    if (props.meta.current_page < props.meta.last_page) {
        await props.fetchData(props.meta.current_page + 1, true)
    }
}
</script>

<template>
    <section class="pagination-wrapper">
        <el-config-provider v-if="meta && meta.total > meta.per_page" :locale="elementLocale">
            <el-pagination
                background
                layout="prev, pager, next"
                :current-page="meta.current_page"
                :page-size="meta.per_page"
                :total="meta.total"
                @current-change="handlePageChange"
            />
        </el-config-provider>

        <button
            v-if="meta && meta.current_page < meta.last_page"
            type="button"
            class="load-more-btn"
            :aria-disabled="isLoading"
            @click="loadMore"
        >
            <span>Показати ще</span>
        </button>
    </section>
</template>
<style scoped lang="scss">
.pagination-wrapper {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2rem;
    margin-top: 2rem;
}

// Елементи сторінок рендерить ElPagination: у scoped-стилях — через :deep
.pagination-wrapper :deep(.el-pagination.is-background .el-pager li:not(.is-disabled).is-active) {
    background-color:$color-accent !important;
    color: $color-black !important;
}

.load-more-btn {
    padding: 10px 25px;
    background-color: $color-accent;
    border: 2px solid $color-accent;
    // Білий текст на $color-accent має контраст 2.1:1, чорний — 8:1 (як у .el-button--warning)
    color: $color-black;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    transition: all 0.3s ease;

    &:hover {
        color: $color-black;
        border-color: #bd7905;
        box-shadow: $shadow-lg;
    }

    // aria-disabled, а не disabled: кнопка не губить фокус клавіатури, поки новини вантажаться
    &[aria-disabled='true'] {
        opacity: 0.6;
        cursor: progress;
    }
}
</style>
