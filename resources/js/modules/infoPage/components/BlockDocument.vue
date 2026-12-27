<script setup lang="ts">
import {computed} from 'vue'
import {isPdfFile} from '@/modules/infoPage/utils'

const props = defineProps<{
    filePath: string
    title: string | null
    height: number
}>()

const isPdf = computed(() => isPdfFile(props.filePath))
</script>

<template>
    <div class="w-full mt-3 rounded-lg overflow-hidden bg-gray-200">
        <iframe
            v-if="isPdf"
            :src="`${filePath}#toolbar=0`"
            :title="title ?? 'Документ'"
            width="100%"
            :height="height"
        />

        <!-- Посилання є для всіх документів. Word/Excel в iframe браузер не показує, а завантажує файлом (в акордеоні —
             при кожному розгортанні), а PDF мобільні браузери в iframe часто не гортають.
             click.stop: клік по посиланню не згортає картку-акордеон -->
        <a
            :href="filePath"
            target="_blank"
            class="inline-block p-3 no-underline"
            @click.stop
        >
            Відкрити документ
        </a>
    </div>
</template>
