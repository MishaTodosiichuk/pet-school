<script setup lang="ts">
import {ref, onMounted, onBeforeUnmount, nextTick, watch} from 'vue'
import {ArrowDown} from '@element-plus/icons-vue'
import {ElIcon} from 'element-plus'
import 'element-plus/es/components/icon/style/css'
import type {PageBlockType} from '@/modules/infoPage/types'
import {gsap, motionDuration, MOTION_INOUT_EASE, playVideo, sanitizeHtml} from '@/modules/app/composables'
import {useTextImages} from '@/modules/infoPage/composables'
import BlockDocument from './BlockDocument.vue'

const props = defineProps<{
    block: PageBlockType
    pageTitle: string
    isOpened: boolean
}>()

const emit = defineEmits<{
    (e: 'toggle'): void
}>()

const textRef = ref<HTMLElement | null>(null)
const isExpandable = ref(false)

useTextImages(textRef, () => props.block.text)

// Від фото у трьох рядках згорнутого тексту було б видно лише край, тож до розгортання їх сховано
const hidesPhotos = ref(!props.isOpened)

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
    const hasPhotos = [...textRef.value.querySelectorAll('img')].some((image) => !image.closest('.rich-text-video'))

    isExpandable.value = hasFile || hasPhotos || textRef.value.scrollHeight > collapsedHeight + 5

    // gsap.set нижче зупиняє анімацію згортання, і її onComplete, який ховає фото, уже не спрацює
    if (!props.isOpened) hidesPhotos.value = true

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
    async (opened) => {
        if (!textRef.value || !isExpandable.value) return

        // Висота відкритого блоку міряється вже з фото, а під час згортання вони ховаються в кінці
        if (opened) {
            hidesPhotos.value = false
            await nextTick()

            // За цей час блок могли згорнути або закрити сторінку
            if (!textRef.value || !props.isOpened) return
        }

        gsap.to(textRef.value, {
            maxHeight: `${opened ? textRef.value.scrollHeight : getCollapsedHeight(textRef.value)}px`,
            duration: motionDuration(),
            ease: MOTION_INOUT_EASE,
            overwrite: true,
            onComplete: () => {
                if (!opened) hidesPhotos.value = true

                // Блок розгорнуло посилання, що отримало фокус: після зміни висоти воно могло опинитися за екраном
                if (opened && textRef.value?.contains(document.activeElement)) {
                    document.activeElement?.scrollIntoView({block: 'nearest'})
                }
            },
        })
    }
)

const handleItemClick = () => {
    if (!isExpandable.value) return
    emit('toggle')
}

// Посилання в тексті блоку (v-html) відкриваються, а не згортають і розгортають картку. Виділення тексту мишею теж
// завершується кліком: блок лишається відкритим, щоб текст можна було скопіювати
const handleCardClick = (event: MouseEvent) => {
    if (event.target instanceof Element && event.target.closest('a')) return
    // Клік по відео запускає його: згорнутий блок розгортається, а відкритий лишається відкритим
    if (props.isOpened && event.target instanceof Element && event.target.closest('.rich-text-video')) return
    if (window.getSelection()?.toString()) return

    handleItemClick()
}

// Tab доходить і до посилань у схованій частині згорнутого тексту: блок розгортається, щоб їх було видно
const handleTextFocus = (event: FocusEvent) => {
    if (props.isOpened || !(event.target instanceof Element) || !event.target.matches(':focus-visible')) return

    handleItemClick()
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
        @click="handleCardClick"
    >
        <div class="page-block-card__header">
            <h2>{{ block.title }}</h2>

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
                class="page-block-card__text rich-text"
                :class="{
                    'is-expandable': isExpandable,
                    'is-collapsed': !isOpened && isExpandable,
                    'hides-photos': hidesPhotos
                }"
                v-html="sanitizeHtml(block.text, {label: block.title || pageTitle, headingLevel: 2})"
                @click="playVideo"
                @focusin="handleTextFocus"
            />

            <BlockDocument
                v-if="block.filePath && isOpened"
                :file-path="block.filePath"
                :title="block.title"
                :height="500"
            />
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
        h2,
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

        h2 {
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
        color: $color-gray-700;
        overflow: hidden;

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

.page-block-card:hover .page-block-card__text.is-collapsed::after {
    background: linear-gradient(to bottom, transparent, $color-gray-100);
}

// Лише на екрані: у друк блок іде повністю, разом із фото. Прев'ю відео лишається: воно запускається кліком
@media screen {
    .page-block-card__text.hides-photos :deep(img:not(.rich-text-video img)) {
        display: none;
    }
}

// Друк: текст блоків повністю, навіть згорнутих. max-height ставить GSAP у style, тому !important
@media print {
    .page-block-card__text {
        max-height: none !important;

        &.is-collapsed::after {
            display: none;
        }
    }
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
