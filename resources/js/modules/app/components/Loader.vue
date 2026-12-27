<script setup lang="ts">
import {onBeforeUnmount, ref, watch} from 'vue'
import {useLoading} from '@/modules/app/composables/useLoading'
import {gsap} from '@/modules/app/composables/useGsap'
import {useGsapTransition} from '@/modules/app/composables/useGsapTransition'

const {activeLoading} = useLoading()
const fadeTransition = useGsapTransition('fade')

// Спінер — функціональний індикатор, тому крутиться і за «Зменшити рух»
const spinnerRef = ref<HTMLElement | null>(null)
let spinTween: gsap.core.Tween | null = null

watch(spinnerRef, (el) => {
    spinTween?.kill()
    spinTween = el ? gsap.to(el, {rotation: 360, duration: 0.6, ease: 'none', repeat: -1}) : null
})

onBeforeUnmount(() => {
    spinTween?.kill()
})
</script>

<template>
    <Teleport to="body">
        <Transition :css="false" v-bind="fadeTransition">
            <div v-if="activeLoading" class="loading-overlay">
                <div class="loading">
                    <div ref="spinnerRef" class="loading__spinner"></div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped lang="scss">

.loading-overlay {
    position: fixed;
    top: 0;
    width: 100vw;
    // dvh, а не vh: 100vh у мобільному браузері не враховує його панелей, і низ вікна ховався б під ними
    height: 100dvh;
    z-index: 10000;
    background-color: rgba(0, 0, 0, 0.5);
}

.loading {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: 100%;
    padding: $space-10;
    gap: $space-3;
    color: $color-white;
    font-size: $font-size-sm;

    &__spinner {
        width: 82px;
        height: 82px;
        border: 2px solid $color-gray-100;
        border-top-color: $color-primary;
        border-radius: 50%;
    }
}

</style>
