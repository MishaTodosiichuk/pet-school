import { ref, watch, nextTick, computed, type Ref } from 'vue';
import type { Swiper as SwiperClass } from 'swiper';
import { useModalLock } from '@/modules/app/composables';

export function useSwiperLightbox(
    modelValue: () => number | null,
    emitClose: () => void,
    container: Ref<HTMLElement | null>
) {
    const swiperInstance = ref<SwiperClass | null>(null);
    const isOpen = computed(() => modelValue() !== null);

    const onSwiper = (swiper: SwiperClass) => {
        swiperInstance.value = swiper;
    };

    const close = () => {
        emitClose();
    };

    const {focusModal} = useModalLock(isOpen, close, container);

    watch(modelValue, async (newIndex) => {
        if (newIndex !== null) {
            await nextTick();
            if (swiperInstance.value) {
                swiperInstance.value.slideTo(newIndex, 0);
                swiperInstance.value.update();
            }
        }
    }, { immediate: true });

    return {
        swiperInstance,
        onSwiper,
        close,
        focusModal
    };
}
