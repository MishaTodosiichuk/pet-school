<script setup lang="ts">
import {CustomMarker, GoogleMap} from "vue3-google-map";
import {onBeforeUnmount, onMounted, ref, watch} from "vue";
import {BaseSection, EmptyState, Skeleton} from "@/modules/app/components";
import {gsap, isReducedMotion, useLoadingTimeout} from "@/modules/app/composables";

const center = {lat: 48.4494, lng: 25.919}

const mapOptions = {
    disableDefaultUI: true,
    zoomControl: true,
}

declare global {
    interface Window {
        mapApiKey: string;
    }
}

const mapKey = window.mapApiKey;

// Маркер монтується разом з GoogleMap, коли карта наближається до екрана, тому пульс стартує з появою елемента.
// Готовності карти це не означає: до її завантаження маркер схований
const pulseRef = ref<HTMLElement | null>(null);
let pulseTween: gsap.core.Tween | null = null;

watch(pulseRef, (el) => {
    pulseTween?.kill();
    pulseTween = null;

    if (!el || isReducedMotion()) return;

    pulseTween = gsap.fromTo(el,
        {xPercent: -50, scale: 1, opacity: 0.8},
        {scale: 4, opacity: 0, duration: 2, ease: 'power1.out', repeat: -1}
    );
});

// Скрипти Google Maps (~350 КБ) вантажаться, лише коли карта наближається до екрана: вона внизу сторінки, і
// більшість відвідувачів контактів до неї не гортає. Блок до того тримає ту саму висоту, тож нічого не зсувається
const mapRef = ref<HTMLElement | null>(null);
const isMapVisible = ref(false);
const {status: mapStatus, startLoading, finishLoading} = useLoadingTimeout();
let mapObserver: IntersectionObserver | null = null;

onMounted(() => {
    if (!mapRef.value) return;

    mapObserver = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting) {
            isMapVisible.value = true;
            startLoading();
            mapObserver?.disconnect();
            mapObserver = null;
        }
    }, {rootMargin: '300px 0px'});

    mapObserver.observe(mapRef.value);
});

onBeforeUnmount(() => {
    mapObserver?.disconnect();
    pulseTween?.kill();
});
</script>

<template>
    <BaseSection>
        <h2 class="heading-line">Карта</h2>

        <div ref="mapRef" class="relative w-full h-[450px] rounded-xl overflow-hidden">
            <Skeleton v-if="mapStatus === 'loading'" class="absolute inset-0"/>
            <!-- Під картою: якщо вона завантажиться із запізненням, то перекриє повідомлення -->
            <EmptyState
                v-else-if="mapStatus === 'timeout'"
                class="absolute inset-0"
                title="Не вдалося завантажити карту"
                text="Спробуйте оновити сторінку"
            />
            <GoogleMap
                v-if="isMapVisible"
                :api-key="mapKey"
                class="relative w-full h-full"
                :center="center"
                :zoom="15"
                :options="mapOptions"
                @tilesloaded="finishLoading"
            >
                <CustomMarker :options="{ position: center }">
                    <div class="map-marker-wrapper">
                        <div class="map-marker">
                            <div class="marker-content">
                                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path
                                        d="M12 2C8.13 2 5 5.13 5 9C5 14.25 12 22 12 22C12 22 19 14.25 19 9C19 5.13 15.87 2 12 2ZM12 11.5C10.62 11.5 9.5 10.38 9.5 9C9.5 7.62 10.62 6.5 12 6.5C13.38 6.5 14.5 7.62 14.5 9C14.5 10.38 13.38 11.5 12 11.5Z"
                                        fill="currentColor"/>
                                </svg>
                            </div>
                            <div ref="pulseRef" class="marker-pulse"></div>
                        </div>
                    </div>
                </CustomMarker>
            </GoogleMap>
        </div>
    </BaseSection>
</template>

<style scoped lang="scss">
.map-marker-wrapper {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.map-marker {
    position: relative;
    width: 40px;
    height: 40px;
    color: $color-accent;
    cursor: pointer;

    .marker-content {
        position: relative;
        z-index: 2;
        width: 100%;
        height: 100%;
        filter: drop-shadow(0 4px 4px rgba(0, 0, 0, 0.4));
    }

    .marker-pulse {
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 12px;
        height: 12px;
        background-color: currentColor;
        border-radius: 50%;
        z-index: 1;
        opacity: 0.6;
    }
}
</style>
