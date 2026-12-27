<script setup lang="ts">
import type {BreadcrumbType} from "@/modules/app/types";
import Skeleton from "./Skeleton.vue";

// Останній пункт без адреси — поточна сторінка (поки її назва вантажиться, останнім стоїть розділ). «Головна» додається сама
defineProps<{
    items: BreadcrumbType[]
    // Назва поточної сторінки ще вантажиться
    isLoading?: boolean
}>()
</script>

<template>
    <!-- Рядок має сталу висоту, а довгі назви обрізаються: назва новини чи сторінки з'являється після завантаження й не
         має зсувати вміст під собою -->
    <nav aria-label="Хлібні крихти" class="breadcrumbs h-6 text-sm leading-6 text-gray-600">
        <ol class="flex">
            <li class="shrink-0">
                <RouterLink to="/" class="underline-offset-2 hover:underline">Головна</RouterLink>
            </li>
            <li
                v-for="(item, index) in items"
                :key="index"
                class="before:mx-2 before:font-normal before:text-gray-600 before:content-['/']"
                :class="item.to ? 'shrink-0' : 'min-w-0 truncate'"
                :aria-current="!item.to && index === items.length - 1 ? 'page' : undefined"
            >
                <RouterLink v-if="item.to" :to="item.to" class="underline-offset-2 hover:underline">{{ item.title }}</RouterLink>
                <template v-else>{{ item.title }}</template>
            </li>
            <li v-if="isLoading" class="flex items-center before:mx-2 before:text-gray-600 before:content-['/']" aria-hidden="true">
                <Skeleton class="h-4 w-32"/>
            </li>
        </ol>
    </nav>
</template>

<style lang="scss" scoped>
// Посилання — синім, поточна сторінка — як активний пункт меню; розділ без своєї сторінки лишається сірим
.breadcrumbs {
    a {
        color: $color-primary;
    }

    [aria-current='page'] {
        font-weight: 600;
        color: $color-accent-on-light;
    }
}
</style>
