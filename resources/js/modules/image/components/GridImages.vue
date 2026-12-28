<script setup lang="ts">
import ImagesLightbox from "./ImagesLightbox.vue";
import {ref} from "vue";
import {ImageType} from "@/modules/image/types";
import {useReveal} from "@/modules/app/composables";
import Skeleton from "@/modules/app/components/Skeleton.vue";
import LoadingImage from "./LoadingImage.vue";
import {imageSrcset} from "@/modules/image/composables/useImageSrcset";

const props = withDefaults(defineProps<{
    images: ImageType[] | null
    isLoading?: boolean
}>(),{
    images: () => [],
    isLoading: false,
})

const activeIndex = ref<number | null>(null);
const gridRef = ref<HTMLElement | null>(null);

// Фото з'являються в сітці, коли зникають скелетони
useReveal(gridRef, '.image-item', () => props.isLoading ? null : props.images);
</script>

<template>
    <div ref="gridRef" class="images-block">
        <template v-if="isLoading">
            <Skeleton v-for="index in 10" :key="index" class="aspect-square"/>
        </template>
        <template v-else>
            <!-- Кнопка, а не div: лайтбокс відкривається й з клавіатури -->
            <button
                v-for="(image, index) in images"
                :key="image.url"
                type="button"
                class="image-item"
                :aria-label="`Відкрити фото ${index + 1}${image.alt ? `: ${image.alt}` : ''}`"
                @click="activeIndex = index"
            >
                <LoadingImage
                    loading="lazy"
                    :src="image.thumbUrl ?? image.url"
                    :srcset="imageSrcset(image)"
                    sizes="(max-width: 768px) 50vw, (max-width: 1024px) 33vw, 220px"
                    :alt="image.alt ?? undefined"
                    width="150"
                    height="150"
                />
            </button>
        </template>
    </div>
    <ImagesLightbox
        v-if="images?.length"
        :images="images"
        v-model="activeIndex"
    />
</template>

<style scoped lang="scss">
.images-block {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: $space-4;

    @media (max-width: $breakpoint-lg) {
        grid-template-columns: repeat(3, 1fr);
    }

    @media (max-width: $breakpoint-md) {
        grid-template-columns: repeat(2, 1fr);
    }

    .image-item {
        display: block;
        position: relative;
        // Квадрат ще до завантаження фото: інакше висота йшла б за фото й сторінка зсувалася
        aspect-ratio: 1;
        padding: 0;
        border: 0;
        background: none;

        &:focus-visible {
            outline: 2px solid $color-accent-on-light;
            outline-offset: 2px;
        }
    }

    :deep(img) {
        width: 100%;
        height: 100%;
        object-fit: cover;
        cursor: pointer;
        // Без opacity: її анімує GSAP, коли фото завантажилось
        transition: transform 0.3s ease, box-shadow 0.3s ease;

        &:hover {
            box-shadow: $shadow-lg;
            transform: translateY(-2px);
        }
    }
}
</style>
