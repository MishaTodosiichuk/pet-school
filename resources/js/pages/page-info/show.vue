<script setup lang="ts">
import {storeToRefs} from "pinia";
import {computed, ref, watch} from "vue";
import {usePageStore} from "@/modules/infoPage/stores/pageStore";
import {useRoute, useRouter} from "vue-router";
import {PageBlockAccordionItem} from "@/modules/infoPage/components";
import {PageBlockSingle} from "@/modules/infoPage/components";
import {BaseLine, BaseSection, Breadcrumbs, EmptyState, Skeleton, SkeletonLines} from "@/modules/app/components";
import {useMenuStore} from "@/modules/menu/stores";
import {useReveal} from "@/modules/app/composables";
import {setPageTitle, showNotFound} from "@/modules/app/utils";

const pageStore = usePageStore();
const menuStore = useMenuStore();
const route = useRoute();
const router = useRouter();
const {pageInfo, pageError} = storeToRefs(pageStore);

const openedBlockId = ref<string | null>(null);
const blocksRef = ref<HTMLElement | null>(null);

const blocks = computed(() => {
    return pageInfo.value?.page?.blocks || [];
});

// Після збою заголовок каже, що не вдалося завантажити, а не лишається порожнім
const heading = computed(() => {
    return pageInfo.value?.title ?? (pageError.value === 'failed' ? 'Не вдалося завантажити сторінку' : '');
});

// Розділ крихт береться з меню: без очікування на нього він вставлявся б у вже показані крихти
const isBreadcrumbsLoading = computed(() => pageError.value !== 'failed' && (!pageInfo.value || menuStore.isLoading));

// Розділ меню — без посилання: на сайті він лише розгортає список своїх сторінок
const breadcrumbs = computed(() => {
    if (!pageInfo.value || isBreadcrumbsLoading.value) return [];

    const section = menuStore.sectionOf(route.params.slug as string);

    return [...(section ? [{title: section.title}] : []), {title: pageInfo.value.title}];
});

const fetchPageData = async (currentSlug: string) => {
    if (!currentSlug) {
        return;
    }

    const path = route.path;

    await pageStore.getPageData(currentSlug);

    // Поки дані вантажились, відкрили іншу сторінку: 404 замінила б уже її
    if (route.path !== path) {
        return;
    }

    // Пункту меню немає (або його зняли з публікації): сторінка 404. Збій сервера чи мережі — не 404: сторінка
    // показує повідомлення про помилку завантаження
    if (!pageInfo.value && pageError.value === 'not-found') {
        await showNotFound(router, route);
    }
};

// watch зупиняється разом з компонентом: запізніла відповідь не змінить заголовок іншої сторінки
watch(pageInfo, (info) => {
    if (info) setPageTitle(info.title);
});

useReveal(blocksRef, '.page-block-card, .page-blocks-single', () => blocks.value);

const toggleBlock = (uuid: string) => {
    openedBlockId.value = openedBlockId.value === uuid ? null : uuid;
};

// Запит стартує ще в setup: стор синхронно скидає pageInfo до першого рендеру, тож сторінка не покаже на мить блоки
// попередньої інфосторінки. Поки pageInfo порожній, дані ще вантажаться (після помилки — 404 чи повідомлення), а
// блоки з'являються разом з даними, в одному оновленні. Зміни slug окремо не відстежуємо: TheMainContent ключує
// сторінку за route.path (out-in), тож інша сторінка меню — новий екземпляр компонента, створений після зникнення
// старої
fetchPageData(route.params.slug as string);
</script>

<template>
    <Breadcrumbs :items="breadcrumbs" :is-loading="isBreadcrumbsLoading"/>
    <BaseSection>
        <!-- Поки дані вантажаться, заголовок зі скелетоном тримає місце (без зсуву розкладки), але схований від
             екранних читалок -->
        <h1 class="heading-line" :aria-hidden="heading ? undefined : 'true'">
            <Skeleton v-if="!heading" tag="span" class="block h-[1lh] w-1/2"/>
            <template v-else>{{ heading }}</template>
        </h1>
    </BaseSection>

    <BaseSection>
        <div ref="blocksRef">
            <EmptyState v-if="pageError === 'failed'" text="Спробуйте оновити сторінку"/>

            <PageBlockSingle v-else-if="pageInfo && blocks.length <= 1" :blocks="blocks" :page-title="heading"/>

            <div v-else-if="pageInfo" class="page-blocks">
                <template v-for="block in blocks" :key="block.uuid">
                    <PageBlockAccordionItem
                        :block="block"
                        :page-title="heading"
                        :is-opened="openedBlockId === block.uuid"
                        @toggle="toggleBlock(block.uuid)"
                    />
                    <BaseLine />
                </template>
            </div>

            <Skeleton v-else class="flex flex-col gap-8 py-4">
                <div v-for="index in 4" :key="index" class="flex flex-col gap-3">
                    <div class="h-6 w-1/2 rounded bg-gray-200"></div>
                    <SkeletonLines/>
                </div>
            </Skeleton>
        </div>
    </BaseSection>
</template>

<style scoped lang="scss">
.page-blocks {
    display: flex;
    flex-direction: column;
}
</style>
