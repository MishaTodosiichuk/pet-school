<script setup lang="ts">
import {ref, watch} from 'vue';
import type {Swiper as SwiperClass} from 'swiper';
import {Swiper, SwiperSlide} from 'swiper/vue';
import {A11y, Navigation, Pagination, Keyboard} from 'swiper/modules';
import {ImageType} from "@/modules/image/types";
import LoadingImage from "./LoadingImage.vue";
import {useSwiperLightbox} from "@/modules/image/composables";
import {useGsapTransition} from "@/modules/app/composables";
import {swiperA11y} from "@/modules/app/utils";

import 'swiper/css';
import 'swiper/css/a11y';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

const props = withDefaults(defineProps<{
    images: ImageType[] | null,
    modelValue: number | null
}>(), {
    images: () => [],
    modelValue: null
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: null): void
}>();

const modules = [A11y, Navigation, Pagination, Keyboard];
const fadeTransition = useGsapTransition('fade');

const overlayRef = ref<HTMLElement | null>(null);

const {onSwiper, close, focusModal} = useSwiperLightbox(
    () => props.modelValue,
    () => emit('update:modelValue', null),
    overlayRef,
);

// Оригінали (до 2 МБ кожен) вантажаться лише для поточного слайда й сусідніх, а не для всієї галереї одразу
const activeSlide = ref(0);
const isNearActive = (index: number) => Math.abs(index - activeSlide.value) <= 1;
const onSlideChange = (swiper: SwiperClass) => {
    activeSlide.value = swiper.activeIndex;
};

watch(() => props.modelValue, (index) => {
    if (index !== null) activeSlide.value = index;
}, {immediate: true});
</script>

<template>
    <Transition :css="false" v-bind="fadeTransition" @after-enter="focusModal">
        <div
            v-if="modelValue !== null"
            ref="overlayRef"
            class="lightbox-overlay"
            role="dialog"
            aria-modal="true"
            aria-label="Перегляд фото"
            tabindex="-1"
            @click.self="close"
        >
            <button type="button" class="close-btn" @click="close" aria-label="Закрити">×</button>
            <div class="lightbox-container">
                <swiper
                    :modules="modules"
                    :slides-per-view="1"
                    :space-between="50"
                    :initial-slide="modelValue"
                    navigation
                    :a11y="swiperA11y"
                    :keyboard="{ enabled: true }"
                    :pagination="{ type: 'fraction' }"
                    @swiper="onSwiper"
                    @slide-change="onSlideChange"
                    class="lightbox-swiper"
                >
                    <swiper-slide v-for="(image, index) in images" :key="index">
                        <div class="image-wrapper">
                            <LoadingImage
                                v-if="isNearActive(index)"
                                :src="image.url"
                                :alt="image.alt ?? undefined"
                                class="lightbox-image"
                                skeleton-class="!bg-white/20"
                            />
                        </div>
                    </swiper-slide>
                </swiper>
            </div>
        </div>
    </Transition>
</template>

<style scoped lang="scss">
.lightbox-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    // dvh, а не vh: 100vh у мобільному браузері не враховує його панелей, і низ вікна ховався б під ними
    height: 100dvh;
    background: rgba(0, 0, 0, 0.6);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    outline: none;
}

.lightbox-container {
    width: 90%;
    max-width: 1200px;
    height: 70%;
}

.lightbox-swiper {
    width: 100%;
    height: 100%;

    :deep(.swiper-button-next), :deep(.swiper-button-prev) {
        color: white;
    }

    :deep(.swiper-pagination-fraction) {
        bottom: -30px;
    }
}

.image-wrapper {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;

    :deep(.lightbox-image) {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        box-shadow: 0 0 30px rgba(0, 0, 0, 0.5);
    }
}

.close-btn {
    position: absolute;
    top: 20px;
    right: 30px;
    background: none;
    border: none;
    color: #fff;
    font-size: 3.125rem;
    cursor: pointer;
    z-index: 10000;
    line-height: 1;
}
</style>
