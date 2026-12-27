<script setup lang="ts">
import Skeleton from "@/modules/app/components/Skeleton.vue";
</script>

<template>
    <!-- Розміри — як у Card: на телефоні фото над текстом, далі — збоку -->
    <Skeleton class="flex w-full flex-col gap-4 sm:flex-row">
        <div class="aspect-[3/2] w-full shrink-0 rounded-lg bg-gray-200 sm:aspect-auto sm:h-[187px] sm:w-[281px]"></div>
        <div class="flex flex-1 flex-col gap-3 md:py-2">
            <div class="h-7 w-3/4 rounded bg-gray-200"></div>
            <div class="h-4 w-full rounded bg-gray-200"></div>
            <div class="h-4 w-11/12 rounded bg-gray-200"></div>
            <div class="h-4 w-2/3 rounded bg-gray-200"></div>
            <div class="h-4 w-24 rounded bg-gray-200"></div>
        </div>
    </Skeleton>
</template>
