<script setup lang="ts">

import {useRoute, useRouter} from "vue-router";
import {computed, onBeforeUnmount, onMounted, ref, watch} from "vue";
import {useNewsStore} from "@/modules/news/stores/";
import {storeToRefs} from "pinia";
import {useShare} from "@/modules/news/composables/useShare";
import {GridImages} from "@/modules/image/components";
import {BaseSection, BaseLine, Breadcrumbs, EmptyState, FaIcon} from "@/modules/app/components";
import {gsap, isReducedMotion, playVideo, sanitizeHtml} from "@/modules/app/composables";
import {setPageTitle, showNotFound} from "@/modules/app/utils";
import {imageSrcset} from "@/modules/image/composables";

const route = useRoute()
const router = useRouter()

const newsStore = useNewsStore()
const {share} = useShare()

const {singleNews, singleNewsError} = storeToRefs(newsStore)

// Мерехтіння скелетона, поки новина вантажиться; зникає разом зі скелетоном
const skeletonRef = ref<HTMLElement | null>(null)
let shimmerTween: gsap.core.Tween | null = null

watch(skeletonRef, (el) => {
    shimmerTween?.kill()
    shimmerTween = null

    if (!el || isReducedMotion()) return

    shimmerTween = gsap.fromTo(el.querySelectorAll('div'),
        {backgroundPosition: '-468px 0'},
        {backgroundPosition: '468px 0', duration: 1.5, ease: 'none', repeat: -1}
    )
})

onBeforeUnmount(() => {
    shimmerTween?.kill()
})

// watch, а не код після запиту: зупиняється разом з компонентом, тож запізніла відповідь не змінить заголовок іншої сторінки
watch(singleNews, (news) => {
    if (news) setPageTitle(news.title)
})

const breadcrumbs = computed(() => [
    {title: 'Новини', to: '/news'},
    ...(singleNews.value ? [{title: singleNews.value.title}] : []),
])

const slug = route.params.slug as string
const path = route.path

onMounted(async () => {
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
})

</script>

<template>
    <Breadcrumbs :items="breadcrumbs"/>
    <BaseSection>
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
                    <img
                        :src="singleNews?.image?.thumbUrl ?? singleNews?.image?.url"
                        :srcset="imageSrcset(singleNews?.image)"
                        sizes="(max-width: 600px) 100vw, 600px"
                        :alt="singleNews?.image?.alt ?? undefined"
                        :width="singleNews?.image?.width ?? undefined"
                        :height="singleNews?.image?.height ?? undefined"
                    >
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

        <div v-else ref="skeletonRef" class="news-page skeleton">
            <div class="skeleton__title"></div>
            <div class="skeleton__info">
                <div class="skeleton__line short"></div>
                <div class="skeleton__line short"></div>
                <div class="skeleton__share"></div>
            </div>
            <div class="skeleton__image"></div>
            <div class="skeleton__text"></div>
            <div class="skeleton__text"></div>
        </div>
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
        width: 100%;
        height: 450px;
        display: flex;
        justify-content: center;

        img {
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

.skeleton {
    &__title {
        height: 40px;
        width: 70%;
        background: #eee;
        margin-bottom: 20px;
    }

    &__info {
        display: flex;
        justify-content: space-between;
        margin-bottom: 30px;
    }

    &__line {
        height: 20px;
        background: #eee;

        &.short {
            width: 150px;
        }
    }

    &__image {
        height: 450px;
        width: 100%;
        background: #eee;
        margin-bottom: 30px;
    }

    &__text {
        height: 15px;
        width: 100%;
        background: #eee;
        margin-bottom: 10px;
    }

    div {
        background: linear-gradient(to right, #eeeeee 8%, #dddddd 18%, #eeeeee 33%);
        background-size: 800px 104px;
        border-radius: 4px;
    }
}
</style>
