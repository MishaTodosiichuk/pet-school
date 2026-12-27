<script setup lang="ts">
import logoSrc from '/public/images/header/logo.png';
import otherLogoSrc from '/public/images/header/otherLogo.webp';
import {onMounted, onUnmounted, ref} from 'vue';
import {gsap, NO_MOTION_PREFERENCE_QUERY} from '@/modules/app/composables/useGsap';

const headerRef = ref<HTMLElement | null>(null);
const mm = gsap.matchMedia();

// Одноразова поява шапки під час першого завантаження сайту
onMounted(() => {
    mm.add(NO_MOTION_PREFERENCE_QUERY, () => {
        gsap.timeline({defaults: {duration: 0.9, ease: 'power3.out'}})
            .from('.header-content__logo', {x: -40, autoAlpha: 0})
            .from('.header-content__other-logo', {x: 40, autoAlpha: 0}, '<')
            .from('.header-content__text', {y: 20, autoAlpha: 0}, '<0.2');
    }, headerRef.value ?? undefined);
});

onUnmounted(() => mm.revert());
</script>

<template>
    <header ref="headerRef" class="header">
        <div class="container-site">
            <div class="header-content">
                <img class="header-content__logo" :src="logoSrc" width="107" height="115"
                     alt="Герб села Васловівці">
                <div class="header-content__text">
                    Васловівський ЗЗСО І-ІІІ ступенів
                </div>
                <img class="header-content__other-logo" :src="otherLogoSrc" width="124"
                     height="124" alt="Емблема Васловівського ЗЗСО І-ІІІ ступенів">
            </div>
        </div>
    </header>
</template>

<style scoped lang="scss">

.header {
    background: $color-gray-200;

    background-image: url('/images/header/header.webp');

    background-repeat: no-repeat;
    background-position: center;

    background-size: cover;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: $space-4 0;

    @media (max-width: $breakpoint-md) {
        justify-content: center;
        height: 170px;
    }

    &__logo, &__other-logo {
        filter: drop-shadow(2px 4px 6px rgba(0, 0, 0, 0.5));

        @media (max-width: $breakpoint-md) {
            display: none;
        }
    }

    &__logo {
        width: 117px;
        height: auto;
    }

    &__other-logo {
        width: 147px;
        height: auto;
    }

    &__text {
        display: flex;
        align-items: center;
        font-family: $font-heading;
        font-size: clamp(1.25rem, 1.2vw + 1rem, 2rem);
        font-style: italic;
        color: $color-white;
        text-align: center;

        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8),
        -1px -1px 2px rgba(0, 0, 0, 0.8),
        1px -1px 2px rgba(0, 0, 0, 0.8),
        -1px 1px 2px rgba(0, 0, 0, 0.8),
        0px 0px 5px rgba(0, 0, 0, 0.5);

    }
}

</style>
