<script setup lang="ts">

import {onMounted, ref} from "vue";
import {storeToRefs} from "pinia";

import {GridImages} from "@/modules/image/components";
import {useImageStore} from "@/modules/image/stores";
import {BaseSection} from "@/modules/app/components";

const imageStore = useImageStore()

const {randomImages} = storeToRefs(imageStore);

// Заголовок видно й під час завантаження, щоб сторінка не зсувалась; без фото (збій або їх ще немає) блок зникає
const isLoaded = ref(false)

onMounted(async () => {
    await imageStore.getRandomImages()
    isLoaded.value = true
})
</script>

<template>
    <template v-if="!isLoaded || randomImages.length">
        <BaseSection>
            <h2 class="heading-line">Випадкові фото</h2>
        </BaseSection>
        <BaseSection>
            <GridImages :images="randomImages" :is-loading="!isLoaded"/>
        </BaseSection>
    </template>
</template>
