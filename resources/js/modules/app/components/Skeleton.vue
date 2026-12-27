<script setup lang="ts">
import {ref} from 'vue'
import {useSkeletonPulse} from '@/modules/app/composables/useSkeletonPulse'

// Заглушка на місці контенту, що вантажиться. Без слота — один сірий блок, розмір задають класи; зі слотом — група
// блоків, які мерехтять разом
withDefaults(defineProps<{
    // span — усередині заголовка чи іншого рядкового тексту
    tag?: 'div' | 'span'
}>(), {
    tag: 'div',
})

const skeletonRef = ref<HTMLElement | null>(null)

useSkeletonPulse(skeletonRef)
</script>

<template>
    <component
        :is="tag"
        ref="skeletonRef"
        aria-hidden="true"
        :class="{'rounded bg-gray-200': !$slots.default}"
    >
        <slot/>
    </component>
</template>
