<script setup lang="ts">
import {ref, onMounted, onBeforeUnmount, nextTick, watch} from 'vue'
import {ArrowDown} from '@element-plus/icons-vue'
import {ElIcon} from 'element-plus'
import 'element-plus/es/components/icon/style/css'
import type {PageBlockType} from '@/modules/infoPage/types'
import {gsap, motionDuration, MOTION_INOUT_EASE, sanitizeHtml} from '@/modules/app/composables'
import {isPdfFile} from '@/modules/infoPage/composables'

const props = defineProps<{
    block: PageBlockType
    isOpened: boolean
}>()

const emit = defineEmits<{
    (e: 'toggle'): void
}>()

const textRef = ref<HTMLElement | null>(null)
const isExpandable = ref(false)

// Висота згорнутого тексту — приблизно три рядки
const getCollapsedHeight = (el: HTMLElement) => 4.2 * (parseFloat(getComputedStyle(el).fontSize) || 16)

const checkTruncation = async () => {
    await nextTick()

    // Блок із файлом розгортається завжди: у відкритому видно документ
    const hasFile = !!props.block.filePath

    if (!textRef.value) {
        isExpandable.value = hasFile
        return
    }

    const collapsedHeight = getCollapsedHeight(textRef.value)

    isExpandable.value = hasFile || textRef.value.scrollHeight > collapsedHeight + 5

    // Відкритий блок після зміни ширини (поворот екрана) лишається відкритим на всю нову висоту тексту
    gsap.set(textRef.value, {
        // Рядок з px: із початкового max-height: none GSAP не виставить число без одиниці
        maxHeight: `${props.isOpened && isExpandable.value ? textRef.value.scrollHeight : collapsedHeight}px`,
        overwrite: true,
    })
}

let resizeTimer: ReturnType<typeof setTimeout> | null = null

const onResize = () => {
    if (resizeTimer) clearTimeout(resizeTimer)

    resizeTimer = setTimeout(checkTruncation, 150)
}

watch(
    () => props.isOpened,
    (opened) => {
        if (!textRef.value || !isExpandable.value) return

        gsap.to(textRef.value, {
            maxHeight: `${opened ? textRef.value.scrollHeight : getCollapsedHeight(textRef.value)}px`,
            duration: motionDuration(),
            ease: MOTION_INOUT_EASE,
            overwrite: true,
        })
    }
)

const handleItemClick = () => {
    if (!isExpandable.value) return
    emit('toggle')
}

watch(
    () => [props.block.text, props.block.filePath],
    () => checkTruncation()
)

onMounted(() => {
    checkTruncation()
    window.addEventListener('resize', onResize)
})

onBeforeUnmount(() => {
    window.removeEventListener('resize', onResize)

    if (resizeTimer) clearTimeout(resizeTimer)
})
</script>

<template>
    <div
        class="page-block-card"
        :class="{
            'is-opened': isOpened,
            'is-disabled': !isExpandable
        }"
        @click="handleItemClick"
    >
        <div class="page-block-card__header">
            <h3>{{ block.title }}</h3>

            <button
                v-if="isExpandable"
                type="button"
                class="accordion-arrow"
                :class="{ 'is-rotated': isOpened }"
                :aria-expanded="isOpened"
                :aria-label="isOpened ? 'Згорнути блок' : 'Розгорнути блок'"
                @click.stop="handleItemClick"
            >
                <el-icon :size="24">
                    <ArrowDown/>
                </el-icon>
            </button>
        </div>

        <div class="page-block-card__body">
            <div
                v-if="block.text"
                ref="textRef"
                class="page-block-card__text"
                :class="{
                    'is-expandable': isExpandable,
                    'is-collapsed': !isOpened && isExpandable
                }"
                v-html="sanitizeHtml(block.text)"
            />

            <div v-if="block.filePath && isOpened" class="pdf-container">
                <iframe
                    v-if="isPdfFile(block.filePath)"
                    :src="`${block.filePath}#toolbar=0`"
                    :title="block.title ?? 'Документ'"
                    width="100%"
                    height="500"
                />

                <!-- Word/Excel в iframe браузер не показує, а завантажує при кожному розгортанні блоку -->
                <a
                    v-else
                    :href="block.filePath"
                    target="_blank"
                    class="download-file"
                    @click.stop
                >
                    Відкрити документ
                </a>
            </div>
        </div>

        <div v-if="block.published" class="page-block-card__footer">
            <span class="date">{{ block.published }}</span>
        </div>
    </div>
</template>

<style scoped lang="scss">
.page-block-card {
    display: flex;
    flex-direction: column;
    width: 100%;
    padding: $space-4;
    border-radius: 12px;
    background-color: transparent;
    cursor: pointer;
    transition: background-color 0.2s ease;

    &:hover:not(.is-disabled) {
        background-color: $color-gray-100;

        // $color-accent на світлому фоні має контраст 2:1
        h3,
        .accordion-arrow {
            color: $color-accent-on-light;
        }
    }

    &.is-opened {
        background-color: $color-gray-100;
    }

    &.is-disabled {
        cursor: default;
    }

    &__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: $space-3;

        h3 {
            margin: 0;
            font-size: $font-size-lg;
            font-weight: 700;
            color: $color-gray-700;
            transition: color 0.2s ease;
        }
    }

    &__body {
        margin-top: $space-2;
    }

    &__text {
        position: relative;
        font-size: $font-size-md;
        line-height: 1.6;
        color: $color-gray-700;
        overflow: hidden;
        overflow-wrap: break-word;
        word-break: break-word;

        :deep(p) {
            margin-bottom: $space-2;

            &:last-child {
                margin-bottom: 0;
            }
        }

        &.is-collapsed::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2em;
            background: linear-gradient(to bottom, transparent, rgba(255, 255, 255, 0.95));
            pointer-events: none;
        }
    }

    &__footer {
        margin-top: $space-3;

        .date {
            font-size: $font-size-sm;
            font-style: italic;
            color: $color-gray-500;
        }
    }
}

.page-block-card:hover .page-block-card__text.is-collapsed::after,
.page-block-card.is-opened .page-block-card__text.is-collapsed::after {
    background: linear-gradient(to bottom, transparent, $color-gray-100);
}

.pdf-container {
    width: 100%;
    margin-top: $space-3;
    border-radius: 8px;
    overflow: hidden;
    background: $color-gray-200;
}

.download-file {
    display: inline-block;
    padding: $space-3;
    text-decoration: none;
}

.accordion-arrow {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: transparent;
    border: none;
    padding: 0;
    color: $color-gray-500;
    cursor: pointer;
    transition: transform 0.3s ease, color 0.2s ease;

    &.is-rotated {
        transform: rotate(180deg);
        color: $color-accent-on-light;
    }
}
</style>
