<script setup lang="ts">
import Skeleton from "@/modules/app/components/Skeleton.vue";
import SkeletonLines from "@/modules/app/components/SkeletonLines.vue";
</script>

<template>
    <!-- Розміри — як у Card: на телефоні фото над текстом, далі — збоку -->
    <Skeleton class="flex w-full flex-col gap-4 min-[641px]:flex-row">
        <div class="aspect-[3/2] w-full shrink-0 rounded-lg bg-gray-200 min-[641px]:aspect-auto min-[641px]:h-[187px] min-[641px]:w-[281px]"></div>
        <div class="flex flex-1 flex-col gap-3 min-[769px]:py-2">
            <div class="h-7 w-3/4 rounded bg-gray-200"></div>
            <SkeletonLines/>
            <div class="h-4 w-24 rounded bg-gray-200"></div>
        </div>
    </Skeleton>
</template>
