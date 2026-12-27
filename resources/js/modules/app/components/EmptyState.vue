<script setup lang="ts">
// Блок замість контенту: нічого не знайдено, не вдалося завантажити, сторінки немає. Дія (посилання) — у слоті.
withDefaults(defineProps<{
    title?: string
    text?: string
    // h1, коли блок і є сторінкою (404)
    titleTag?: 'p' | 'h1'
}>(), {
    title: '',
    text: '',
    titleTag: 'p',
})
</script>

<template>
    <div class="flex min-h-[300px] w-full items-center justify-center text-center">
        <div class="flex w-full flex-col items-center gap-4">
            <component :is="titleTag" v-if="title" :class="{'text-xl font-semibold text-gray-500': titleTag === 'p'}">
                {{ title }}
            </component>
            <span v-if="text" class="text-base text-gray-500">{{ text }}</span>
            <slot/>
        </div>
    </div>
</template>
