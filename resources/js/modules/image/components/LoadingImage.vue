<script setup lang="ts">
import {onBeforeUnmount, onMounted, ref} from 'vue'
import Skeleton from '@/modules/app/components/Skeleton.vue'
import {gsap, MOTION_EASE, motionDuration} from '@/modules/app/composables/useGsap'

// Фото зі скелетоном, поки вантажиться файл. Атрибути (src, srcset, alt, class тощо) отримує <img>. Скелетон накриває
// батьківський блок, тож той має position: relative. Кореневих вузлів два: стилі батька для <img> — через :deep
defineOptions({inheritAttrs: false})

defineProps<{
    skeletonClass?: string
}>()

const imageRef = ref<HTMLImageElement | null>(null)
const isLoading = ref(true)

onMounted(() => {
    if (!imageRef.value) return

    // Фото вже в кеші браузера: показуємо одразу, без анімації
    if (imageRef.value.complete) {
        isLoading.value = false
        return
    }

    gsap.set(imageRef.value, {opacity: 0})
})

// Після помилки теж: замість скелетона видно alt
const show = () => {
    if (!isLoading.value) return

    isLoading.value = false

    if (!imageRef.value) return

    gsap.to(imageRef.value, {
        opacity: 1,
        duration: motionDuration(),
        ease: MOTION_EASE,
        clearProps: 'opacity',
    })
}

onBeforeUnmount(() => {
    gsap.killTweensOf(imageRef.value)
})
</script>

<template>
    <Skeleton v-if="isLoading" tag="span" class="absolute inset-0" :class="skeletonClass"/>
    <img ref="imageRef" v-bind="$attrs" data-loading-image @load="show" @error="show">
</template>
