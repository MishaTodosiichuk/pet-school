<script setup lang="ts">
import {storeToRefs} from "pinia";
import {computed, onMounted, ref, watch} from "vue";
import {usePageStore} from "@/modules/infoPage/stores/pageStore";
import {useRoute, useRouter} from "vue-router";
import {PageBlockAccordionItem} from "@/modules/infoPage/components";
import {PageBlockSingle} from "@/modules/infoPage/components";
import {BaseLine, BaseSection} from "@/modules/app/components";
import {useReveal} from "@/modules/app/composables";

const pageStore = usePageStore();
const route = useRoute();
const router = useRouter();
const {pageInfo} = storeToRefs(pageStore);

const openedBlockId = ref<string | null>(null);
const blocksRef = ref<HTMLElement | null>(null);

const blocks = computed(() => {
    return pageInfo.value?.page?.blocks || [];
});

const fetchPageData = async (currentSlug: string) => {
    if (!currentSlug) {
        return;
    }

    await pageStore.getPageData(currentSlug);

    if (!pageInfo.value) {
        // Пункту меню немає (або його зняли з публікації): сторінка 404, адреса лишається
        await router.replace({
            name: 'not-found',
            params: {pathMatch: route.path.substring(1).split('/')},
            query: route.query,
            hash: route.hash,
        });
    }
};

useReveal(blocksRef, '.page-block-card', () => blocks.value);

const toggleBlock = (uuid: string) => {
    openedBlockId.value = openedBlockId.value === uuid ? null : uuid;
};

onMounted(async () => {
    await fetchPageData(route.params.slug as string);
});

watch(
    () => route.params.slug,
    async (newSlug) => {
        await fetchPageData(newSlug as string);
        openedBlockId.value = null;
    }
);
</script>

<template>
    <BaseSection>
        <h1 class="heading-line">{{ pageInfo?.title }}</h1>
    </BaseSection>

    <BaseSection>
        <PageBlockSingle v-if="blocks.length <= 1" :blocks="blocks"/>

        <div v-else ref="blocksRef" class="page-blocks">
            <template v-for="block in blocks" :key="block.uuid">
                <PageBlockAccordionItem
                    :block="block"
                    :is-opened="openedBlockId === block.uuid"
                    @toggle="toggleBlock(block.uuid)"
                />
                <BaseLine />
            </template>
        </div>
    </BaseSection>
</template>

<style scoped lang="scss">
.page-blocks {
    display: flex;
    flex-direction: column;
}
</style>
