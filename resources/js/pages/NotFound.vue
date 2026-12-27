<script setup lang="ts">
import {Breadcrumbs, EmptyState} from "@/modules/app/components";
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
