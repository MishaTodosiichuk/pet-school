<script setup lang="ts">
import {computed, ref} from 'vue'
import {PageBlockType} from "@/modules/infoPage/types";
import {playVideo, sanitizeHtml} from "@/modules/app/composables";
import {EmptyState} from "@/modules/app/components";
import {useTextImages} from "@/modules/infoPage/composables";
import BlockDocument from "./BlockDocument.vue";

const props = defineProps<{
    blocks: PageBlockType[]
    pageTitle: string
}>()

const singleBlock = computed(() => {
    return props.blocks.length === 1
        ? props.blocks[0]
        : null
})

const textRef = ref<HTMLElement | null>(null)

useTextImages(textRef, () => singleBlock.value?.text)
</script>

<template>
    <div class="page-blocks-single">
        <template v-if="singleBlock">
            <div class="page-blocks__single-item">
                <div class="header-block">
                    <h2 v-if="singleBlock.title">
                        {{ singleBlock.title }}
                    </h2>

                    <span
                        v-if="singleBlock.published"
                        class="date"
                    >
                        {{ singleBlock.published }}
                    </span>
                </div>

                <div
                    v-if="singleBlock.text"
                    ref="textRef"
                    class="description rich-text"
                    v-html="sanitizeHtml(singleBlock.text, {
                        label: singleBlock.title || pageTitle,
                        headingLevel: singleBlock.title ? 2 : 1
                    })"
                    @click="playVideo"
                />

                <BlockDocument
                    v-if="singleBlock.filePath"
                    :file-path="singleBlock.filePath"
                    :title="singleBlock.title"
                    :height="800"
                />
            </div>
        </template>

        <template v-else>
            <EmptyState
                title="Нам шкода, даних для даної сторінки не знайдено :("
                text="Спробуйте звʼязатися з адміністрацією"
            >
                <RouterLink to="/contacts" class="el-button el-button--warning !h-12 w-full max-w-[363px]">
                    Перейти на сторінку контактів
                </RouterLink>
            </EmptyState>
        </template>
    </div>
</template>

<style scoped lang="scss">
.header-block {
    display: flex;
    justify-content: space-between;
    max-width: 100%;
}

.date {
    font-size: $font-size-sm;
    color: $color-gray-500;
    font-style: italic;
}

.page-blocks__single-item {
    h2 {
        margin-bottom: $space-2;
        width: 86%;

        @media (max-width: 1000px) {
            width: 70%;
        }
    }

    .description {
        width: 95%;
        margin-bottom: $space-6;
        font-size: $font-size-md;
        color: $color-gray-700;
    }
}
</style>
