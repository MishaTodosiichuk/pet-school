<script setup lang="ts">
import ImagesLightbox from "./ImagesLightbox.vue";
import {ref} from "vue";
import {ImageType} from "@/modules/image/types";
import {useReveal} from "@/modules/app/composables";
import {imageSrcset} from "@/modules/image/composables/useImageSrcset";

const props = withDefaults(defineProps<{
    images: ImageType[] | null
}>(),{
    images: () => [],
})

const activeIndex = ref<number | null>(null);
const gridRef = ref<HTMLElement | null>(null);

useReveal(gridRef, '.image-item', () => props.images);
</script>

<template>
    <div ref="gridRef" class="images-block">
        <div
            v-for="(image, index) in images"
            :key="index"
            class="image-item"
            @click="activeIndex = index"
        >
            <img
                :src="image.thumbUrl ?? image.url"
                :srcset="imageSrcset(image)"
                sizes="(max-width: 768px) 50vw, (max-width: 1024px) 33vw, 220px"
                :alt="image.alt ?? undefined"
                width="150"
                height="150"
            >
        </div>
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

    img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        cursor: pointer;
        transition: 0.3s ease;

        &:hover {
            box-shadow: $shadow-lg;
            transform: translateY(-2px);
        }
    }
}
</style>
