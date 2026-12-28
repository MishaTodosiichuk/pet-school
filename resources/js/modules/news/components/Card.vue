<script setup lang="ts">
import {NewsType} from "@/modules/news/types/news";
import {imageSrcset} from "@/modules/image/composables/useImageSrcset";
import LoadingImage from "@/modules/image/components/LoadingImage.vue";

withDefaults(defineProps<{
    news: NewsType | null,
    // h2, коли над списком немає заголовка секції (сторінка новин), щоб рівні заголовків не перескакували
    headingTag?: 'h2' | 'h3'
}>(), {
    news: null,
    headingTag: 'h3'
})
</script>

<template>
    <RouterLink v-if="news" class="news-item" :to="{ name: 'news-show', params: { slug: news.slug } }">
        <div v-if="news.image" class="news-item__image">
            <LoadingImage
                skeleton-class="rounded-lg"
                loading="lazy"
                :src="news.image.thumbUrl ?? news.image.url"
                :srcset="imageSrcset(news.image)"
                sizes="(max-width: 640px) 100vw, 281px"
                :alt="news.image.alt ?? undefined"
                :width="news.image.width ?? undefined"
                :height="news.image.height ?? undefined"
            />
        </div>

        <div class="news-item__info">
            <component :is="headingTag" class="news-item__title">
                {{ news?.title }}
            </component>
            <!-- Список новин віддає опис коротким текстовим анонсом, без HTML -->
            <div class="news-item__info-description">{{ news?.excerpt }}</div>
            <span>
                {{ news?.published }}
            </span>
        </div>
    </RouterLink>
</template>

<style scoped lang="scss">

.news-item {
    width: 100%;
    display: flex;
    gap: $space-4;
    transition: 0.3s ease;
    border-radius: 8px;

    @media (max-width: $breakpoint-sm) {
        flex-direction: column;
    }

    &:hover {
        transform: translate(2px, 2px);
        box-shadow: $shadow-lg;
        background: $color-gray-100;

        // $color-accent на світлому фоні має контраст 2:1
        .news-item__title {
            color: $color-accent-on-light;
            text-decoration: underline;
        }

        span {
            color: $color-accent-on-light;
        }
    }

    &__image {
        position: relative;
        min-width: 281px;
        max-width: 281px;
        min-height: 187px;
        max-height: 187px;

        @media (max-width: $breakpoint-sm) {
            min-width: 100%;
            max-width: 100%;
            min-height: 100%;
            max-height: 100%;

            // Старе фото без збережених розмірів: без пропорції скелетон мав би нульову висоту
            :deep(img:not([width])) {
                aspect-ratio: 3 / 2;
            }
        }
    }

    :deep(img) {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: flex;
        justify-content: center;
        align-items: center;
        border-radius: 8px;
    }

    &__info {
        padding: $space-2 0;
        display: flex;
        flex-direction: column;
        gap: $space-3;
        font-family: $font-main;
        font-weight: normal;

        @media (max-width: $breakpoint-md) {
            gap: $space-2;
            padding: 0;
        }

        // Розмір глобального h3 і для h2-варіанта
        .news-item__title {
            font-size: 1.25rem;
            transition: 0.3s ease;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        &-description {
            font-size: $font-size-md;
            color: $color-gray-700;

            width: 95%;

            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;

            @media (max-width: $breakpoint-md) {
                -webkit-line-clamp: 3;
            }
        }

        span {
            font-size: $font-size-sm;
            color: $color-gray-500;
            font-style: italic;
            transition: 0.3s ease;
        }
    }
}
</style>
