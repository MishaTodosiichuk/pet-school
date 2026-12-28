<script setup lang="ts">
import {useGalleryStore} from "@/modules/gallery/stores/galleryStore";
import {storeToRefs} from "pinia";
import {computed, onMounted} from "vue";
import {GridImages} from "@/modules/image/components";
import {BaseSection, Breadcrumbs, EmptyState} from "@/modules/app/components";

const galleryStore = useGalleryStore()

const {pageGallery, pageGalleryError} = storeToRefs(galleryStore)
const isLoading = computed(() => !pageGallery.value && !pageGalleryError.value)

onMounted(async () => {
    await galleryStore.getPageGallery()
})
</script>

<template>
    <Breadcrumbs :items="[{title: 'Фотогалерея'}]"/>
    <BaseSection>
        <h1 class="heading-line">Фотогалерея</h1>
    </BaseSection>
    <BaseSection>
        <GridImages
            v-if="isLoading || pageGallery?.images.length"
            :images="pageGallery?.images ?? []"
            :is-loading="isLoading"
        />
        <EmptyState
            v-else-if="pageGalleryError === 'failed'"
            title="Не вдалося завантажити фото"
            text="Спробуйте оновити сторінку"
        />
        <!-- Галерею не створено чи знято з публікації (404) або в ній ще немає фото -->
        <EmptyState v-else title="Фото поки немає"/>
    </BaseSection>
</template>
