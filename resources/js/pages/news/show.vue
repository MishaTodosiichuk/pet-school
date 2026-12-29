<script setup lang="ts">

import {useRoute, useRouter} from "vue-router";
import {computed, watch} from "vue";
import {useNewsStore} from "@/modules/news/stores/";
import {storeToRefs} from "pinia";
import {useShare} from "@/modules/news/composables/useShare";
import {GridImages, LoadingImage} from "@/modules/image/components";
import {BaseSection, BaseLine, Breadcrumbs, EmptyState, FaIcon, Skeleton, SkeletonLines} from "@/modules/app/components";
import {playVideo, sanitizeHtml, useGsapTransition} from "@/modules/app/composables";
import {setPageTitle, showNotFound} from "@/modules/app/utils";
import {imageSrcset} from "@/modules/image/composables";

const route = useRoute()
const router = useRouter()

const newsStore = useNewsStore()
const {share} = useShare()

const {singleNews, singleNewsError} = storeToRefs(newsStore)

const {onEnter} = useGsapTransition('fade')

// watch, а не код після запиту: зупиняється разом з компонентом, тож запізніла відповідь не змінить заголовок іншої сторінки
watch(singleNews, (news) => {
    if (news) setPageTitle(news.title)
})

const breadcrumbs = computed(() => [
    {title: 'Новини', to: '/news'},
    ...(singleNews.value ? [{title: singleNews.value.title}] : []),
])

const isBreadcrumbsLoading = computed(() => !singleNews.value && singleNewsError.value !== 'failed')

const slug = route.params.slug as string
const path = route.path

// Ще в setup: стор синхронно скидає попередню новину, тож перший рендер уже зі скелетоном, а не з нею
const loadNews = async () => {
    await newsStore.getNewsBySlug(slug)

    // Поки новина вантажилась, відкрили іншу сторінку: 404 замінила б уже її, а перегляд зарахувався б іншій новині
    if (route.path !== path) return

    if (!singleNews.value) {
        // Новини немає (або її зняли з публікації): сторінка 404. Збій сервера чи мережі — не 404: замість
        // скелетона сторінка показує повідомлення про помилку завантаження
        if (singleNewsError.value === 'not-found') {
            await showNotFound(router, route)
        }

        return
    }

    await newsStore.incrementViews(singleNews.value.slug)
}

loadNews()

</script>

<template>
    <Breadcrumbs :items="breadcrumbs" :is-loading="isBreadcrumbsLoading"/>
    <BaseSection>
        <Transition :css="false" @enter="onEnter">
            <div v-if="singleNews" class="news-page">
                <h1 class="heading-line">{{ singleNews?.title }}</h1>

                <BaseSection>
                    <div class="news-page__info">
                        <div>Дата: <span>{{ singleNews?.published }}</span></div>
                        <div>Кількість переглядів: <span>{{ singleNews?.viewsCount }}</span></div>
                        <div class="share">
                            <button type="button" aria-label="Поділитися у Facebook" @click="share('facebook', singleNews.title)">
                                <FaIcon name="facebook" class="fa-facebook"/>
                            </button>

                            <button type="button" aria-label="Поділитися в Telegram" @click="share('telegram', singleNews.title)">
                                <FaIcon name="telegram" class="fa-telegram"/>
                            </button>

                            <button type="button" aria-label="Поділитися у Viber" @click="share('viber', singleNews.title)">
                                <FaIcon name="viber" class="fa-viber"/>
                            </button>

                            <button type="button" aria-label="Надрукувати новину" @click="share('print', singleNews.title)">
                                <FaIcon name="print" class="fa-print"/>
                            </button>
                        </div>
                    </div>
                </BaseSection>

                <BaseLine />

                <BaseSection v-if="singleNews.image">
                    <div class="news-page__image">
                        <!-- WebP-копія замість оригіналу (до 2 МБ): блок не ширший за 600px. Свідомий компроміс ваги й
                             різкості: широке фото при висоті 450px і object-fit: cover займає понад 600px, і на екрані 2x
                             копії 1024px трохи бракує (план Task-4, «Відхилення») -->
                        <LoadingImage
                            skeleton-class="mx-auto max-w-[600px]"
                            :src="singleNews?.image?.thumbUrl ?? singleNews?.image?.url"
                            :srcset="imageSrcset(singleNews?.image)"
                            sizes="(max-width: 600px) 100vw, 600px"
                            :alt="singleNews?.image?.alt ?? undefined"
                            :width="singleNews?.image?.width ?? undefined"
                            :height="singleNews?.image?.height ?? undefined"
                        />
                    </div>
                </BaseSection>

                <BaseLine v-if="singleNews.image"/>

                <BaseSection>
                    <div
                        class="news-page__description rich-text"
                        v-html="sanitizeHtml(singleNews?.description, {label: singleNews?.title})"
                        @click="playVideo"
                    ></div>
                </BaseSection>

                <template v-if="singleNews.images.length">
                    <BaseLine />

                    <BaseSection>
                        <h2 class="heading-line">Всі фотографії</h2>
                    </BaseSection>
                    <BaseSection>
                        <GridImages :images="singleNews.images"/>
                    </BaseSection>
                </template>
            </div>

            <!-- Після збою сторінка має заголовок, а не лише повідомлення. Для 404 — скелетон, поки вантажиться сторінка
                 «не знайдено», а не повідомлення про збій -->
            <EmptyState
                v-else-if="singleNewsError === 'failed'"
                title-tag="h1"
                title="Не вдалося завантажити новину"
                text="Спробуйте оновити сторінку"
            />

            <!-- Розмітка й класи — ті самі, що в новини: розкладка скелетона збігається з нею на будь-якій ширині -->
            <Skeleton v-else>
                <h1 class="heading-line">
                    <span class="block h-[1lh] w-3/4 rounded bg-gray-200"></span>
                </h1>

                <BaseSection>
                    <div class="news-page__info">
                        <div class="h-6 w-36 rounded bg-gray-200"></div>
                        <div class="h-6 w-44 rounded bg-gray-200"></div>
                        <div class="h-[35px] w-36 rounded bg-gray-200"></div>
                    </div>
                </BaseSection>

                <BaseLine/>

                <BaseSection>
                    <div class="mx-auto h-[450px] max-w-[600px] rounded bg-gray-200"></div>
                </BaseSection>

                <BaseLine/>

                <BaseSection>
                    <div class="flex flex-col gap-3">
                        <SkeletonLines/>
                    </div>
                </BaseSection>
            </Skeleton>
        </Transition>
    </BaseSection>
</template>

<style scoped lang="scss">
.news-page {
    &__info {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 100%;
        font-family: $font-main;
        color: $color-gray-500;
        font-size: $font-size-md;

        @media (max-width: $breakpoint-md) {
            flex-direction: column;
            align-items: start;
            justify-content: center;
            gap: $space-2;
        }

        span {
            color: #000;
        }

        .share {
            display: flex;
            gap: $space-2;
            align-items: center;

            i {
                font-size: 28px;
                transition: 0.3s ease;

                &:hover {
                    transform: translateY(-2px);
                    filter: drop-shadow(0 2px 3px rgba(0, 0, 0, 0.2));
                }
            }

            .fa-facebook {
                color: #0064E0;
            }

            .fa-telegram {
                color: #26A5E4;
            }

            .fa-viber {
                color: #7360F2;
            }

            .fa-print {
                color: #4B5563;
            }
        }
    }

    &__image {
        position: relative;
        width: 100%;
        height: 450px;
        display: flex;
        justify-content: center;

        :deep(img) {
            // width: auto — атрибути width/height задають лише пропорцію, ширина й далі виходить з висоти блоку
            width: auto;
            max-width: 600px;
            height: 100%;
            object-fit: cover;

            @media (max-width: $breakpoint-md) {
                max-width: 100%;
            }
        }
    }

    &__description {
        font-size: $font-size-md;
    }
}
</style>
