<script setup lang="ts">
import {ref, shallowRef} from 'vue';
import {VideoPause, VideoPlay} from '@element-plus/icons-vue';
import {ElIcon} from 'element-plus';
import 'element-plus/es/components/icon/style/css';
import type {Swiper as SwiperClass} from 'swiper';
import {Swiper, SwiperSlide} from 'swiper/vue';
import {A11y, Navigation, Pagination, Autoplay} from 'swiper/modules';
import {storeToRefs} from 'pinia';
import {useGalleryStore} from "@/modules/gallery/stores";
import {imageSrcset} from "@/modules/image/composables/useImageSrcset";
import LoadingImage from "@/modules/image/components/LoadingImage.vue";
import Skeleton from "@/modules/app/components/Skeleton.vue";
import {useGsapTransition} from "@/modules/app/composables/useGsapTransition";
import {isReducedMotion} from "@/modules/app/composables/useGsap";
import {swiperA11y} from "@/modules/app/utils";

import 'swiper/css';
import 'swiper/css/a11y';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

const modules = [A11y, Navigation, Pagination, Autoplay];
const galleryStore = useGalleryStore();
const {mainGallery, isLoading} = storeToRefs(galleryStore);

const swiperRef = shallowRef<SwiperClass | null>(null);
const isPlaying = ref(false);

// Користувач, який просить зменшити рух, гортає сам; увімкнути автоматичне гортання можна кнопкою
const onSwiper = (swiper: SwiperClass) => {
    swiperRef.value = swiper;

    if (isReducedMotion()) swiper.autoplay.stop();

    isPlaying.value = swiper.autoplay.running;
};

const toggleAutoplay = () => {
    const autoplay = swiperRef.value?.autoplay;

    if (!autoplay) return;

    if (autoplay.running) {
        autoplay.stop();
    } else {
        autoplay.start();
    }

    isPlaying.value = autoplay.running;
};

const {onEnter} = useGsapTransition('fade');

// Ще в setup: стор синхронно вмикає isLoading, тож перший рендер уже зі скелетоном
galleryStore.getMainGallery();
</script>

<template>
    <Transition :css="false" @enter="onEnter">
        <div v-if="mainGallery && mainGallery.images.length" class="relative">
            <swiper
                :modules="modules"
                :slides-per-view="1"
                :space-between="20"
                :navigation="true"
                :pagination="{ clickable: true }"
                :autoplay="{ delay: 5000, pauseOnMouseEnter: true }"
                :a11y="swiperA11y"
                :loop="mainGallery.images.length > 1"
                class="main-slider"
                @swiper="onSwiper"
            >
                <swiper-slide v-for="(image, index) in mainGallery.images" :key="image.url">
                    <LoadingImage
                        class="swiper-image"
                        :src="image.thumbUrl ?? image.url"
                        :srcset="imageSrcset(image)"
                        sizes="(max-width: 1024px) 100vw, 1100px"
                        :alt="image.alt ?? undefined"
                        :width="image.width ?? undefined"
                        :height="image.height ?? undefined"
                        :loading="index === 0 ? 'eager' : 'lazy'"
                        :fetchpriority="index === 0 ? 'high' : 'auto'"
                    />
                </swiper-slide>
            </swiper>

            <button
                v-if="mainGallery.images.length > 1"
                type="button"
                class="absolute bottom-2 right-2 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-white/60 text-xl"
                :aria-label="isPlaying ? 'Зупинити гортання фото' : 'Увімкнути гортання фото'"
                @click="toggleAutoplay"
            >
                <el-icon>
                    <VideoPause v-if="isPlaying"/>
                    <VideoPlay v-else/>
                </el-icon>
            </button>
        </div>
        <Skeleton v-else-if="isLoading" class="slider-skeleton"/>
    </Transition>
</template>

<style scoped lang="scss">

// Заглушка займає ту саму висоту, що й слайдер: інакше після завантаження галереї секції нижче стрибали (CLS)
.swiper,
.slider-skeleton {
    width: 100%;
    height: 430px;

    @media (max-width: $breakpoint-lg) {
        height: 300px;
    }

    @media (max-width: $breakpoint-sm) {
        height: 280px;
    }
}

.swiper-slide {
    overflow: hidden;
    height: 430px;
    display: flex;
    justify-content: center;
    align-items: center;

    @media (max-width: $breakpoint-lg) {
        height: 300px;
    }

    @media (max-width: $breakpoint-sm) {
        height: 280px;
    }
}

:deep(.swiper-image) {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
}


:deep(.swiper-pagination-bullet) {
    background: white !important;
}

:deep(.swiper-pagination-bullet-active) {
    background: $color-accent !important;
}

:deep(.swiper-button-next),
:deep(.swiper-button-prev) {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.6);
}

:deep(.swiper-navigation-icon) {
    color: $color-accent;
    width: 20px !important;
    height: 20px !important;
}
</style>
