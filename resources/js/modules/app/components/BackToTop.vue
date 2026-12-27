<script setup lang="ts">
import {ref, onMounted, onBeforeUnmount} from 'vue'
import {ArrowUp} from "@element-plus/icons-vue"
import {ElIcon} from 'element-plus'
import 'element-plus/es/components/icon/style/css'
import {scrollToTop} from '@/modules/app/composables/useScrollTo'
import {useGsapTransition} from '@/modules/app/composables/useGsapTransition'

const isVisible = ref(false)
let lastScrollTop: number = 0
const popTransition = useGsapTransition('pop')

const handleScroll = () => {
    const currentScrollTop = window.scrollY || document.documentElement.scrollTop

    const isScrollingUp = currentScrollTop < lastScrollTop
    const isNotAtTop = currentScrollTop > 300

    isVisible.value = isScrollingUp && isNotAtTop
    lastScrollTop = currentScrollTop <= 0 ? 0 : currentScrollTop
}

onMounted(() => {
    window.addEventListener('scroll', handleScroll, {passive: true})
})

onBeforeUnmount(() => {
    window.removeEventListener('scroll', handleScroll)
})
</script>

<template>
    <Transition :css="false" v-bind="popTransition">
        <div
            v-show="isVisible"
            class="back-to-top-wrapper"
        >
            <button
                type="button"
                class="back-to-top-button"
                aria-label="Повернутися вгору"
                @click="scrollToTop"
            >
                <el-icon>
                    <ArrowUp/>
                </el-icon>
            </button>
        </div>
    </Transition>
</template>

<style scoped lang="scss">
.back-to-top-wrapper {
    position: fixed;
    z-index: 999;
    bottom: 20px;
    right: 80px;
    cursor: pointer;

    @media (max-width: $breakpoint-lg) {
        bottom: 80px;
        right: 8px;
    }
}

.back-to-top-button {
    width: 50px;
    height: 50px;
    background-color: $color-white;
    color: $color-deep-primary;
    border: 2px solid $color-deep-primary;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    transition: all 0.3s ease;

    .el-icon {
        font-size: 24px;
        stroke-width: 2px;
    }

    &:hover {
        background-color: $color-deep-primary;
        color: $color-white;
        transform: translateY(-5px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
    }
}
</style>
