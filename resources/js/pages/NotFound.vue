<script setup lang="ts">
// Сторінка входить у головний файл, тож імпорт напряму: спільний index.ts потягнув би туди зайві компоненти
import Breadcrumbs from "@/modules/app/components/Breadcrumbs.vue";
import EmptyState from "@/modules/app/components/EmptyState.vue";
</script>

<template>
    <Breadcrumbs :items="[{title: 'Сторінку не знайдено'}]"/>
    <EmptyState
        title-tag="h1"
        title="404 - Сторінку не знайдено"
        text="На жаль, такої сторінки не існує або її було перенесено."
    >
        <!-- На вузьких екранах (320px) кнопка не ширша за контент, інакше з'являється горизонтальний скрол -->
        <RouterLink to="/" class="el-button el-button--warning !h-12 w-full max-w-[363px]">
            Перейти на головну
        </RouterLink>
    </EmptyState>
</template>
