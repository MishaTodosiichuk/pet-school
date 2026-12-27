<script setup lang="ts">
import {computed, ref} from 'vue'
import {Skeleton} from '@/modules/app/components'
import {isPdfFile} from '@/modules/infoPage/utils'

const props = defineProps<{
    filePath: string
    title: string | null
    height: number
}>()

const isPdf = computed(() => isPdfFile(props.filePath))
const isLoading = ref(true)
</script>

<template>
    <div class="w-full mt-3 rounded-lg overflow-hidden bg-gray-200">
        <div v-if="isPdf" class="relative">
            <Skeleton v-if="isLoading" class="absolute inset-0 !bg-gray-300"/>
            <iframe
                class="relative"
                :src="`${filePath}#toolbar=0`"
                :title="title ?? 'Документ'"
                width="100%"
                :height="height"
                @load="isLoading = false"
            />
        </div>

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
