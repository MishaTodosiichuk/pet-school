<script setup lang="ts">
import {ref, onMounted, onBeforeUnmount} from 'vue'
import {TopNavbar} from "@/modules/menu/components";
import {useMenuStore} from "@/modules/menu/stores";
import {useGsapTransition} from "@/modules/app/composables/useGsapTransition";
import FaIcon from "@/modules/app/components/FaIcon.vue";

const menuStore = useMenuStore()
const isStickyVisible = ref(false)
const stickyTransition = useGsapTransition('slideY')
let observer: IntersectionObserver | null = null

onMounted(() => {
    const target = document.getElementById('main-navigate')

    if (target) {
        observer = new IntersectionObserver(([entry]) => {
            isStickyVisible.value = !entry.isIntersecting
        }, {
            threshold: 0,
            rootMargin: '-53px 0px 0px 0px'
        })

        observer.observe(target)
    }
})

onBeforeUnmount(() => {
    if (observer) {
        observer.disconnect()
    }
})
</script>

<template>
    <Transition :css="false" v-bind="stickyTransition">
        <div v-if="isStickyVisible" class="sticky-menu">
            <div class="container-site">
                <div class="sticky-menu-block">
                    <div class="sticky-menu-block__left">
                        <button type="button" aria-label="Відкрити меню" @click="menuStore.openSideMenu()">
                            <FaIcon name="bars"/>
                        </button>
                    </div>
                    <div class="sticky-menu-block__right">
                        <TopNavbar sticky class="!w-fit !p-0"/>
                    </div>
                </div>

            </div>
        </div>
    </Transition>
</template>

<style scoped lang="scss">
.sticky-menu {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    width: 100%;
    z-index: 900;
    background: $color-primary;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);

    display: flex;
    justify-content: center;
    align-items: center;
    height: 60px;
}

.container-site {
    @media (max-width: $breakpoint-xl) {
        width: 100% !important;
    }
}

.sticky-menu-block {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;

    &__left {
        width: fit-content;

        i {
            font-size: 1.75rem;
            color: white;
            cursor: pointer;
            transition: 0.3s ease;

            &:hover {
                color: $color-gray-400;
            }
        }
    }

    &__right {
        width: fit-content;

        @media (max-width: $breakpoint-xs) {
            max-width: 80vw;
            overflow-x: auto;
        }
    }
}
</style>
