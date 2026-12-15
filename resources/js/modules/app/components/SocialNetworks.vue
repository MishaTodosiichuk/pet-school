<script setup lang="ts">
import {computed} from 'vue'
import NzUaIcon from './NzUaIcon.vue'

interface Props {
    size?: number | string
    bg?: string
    pathFill?: string
    alignItems?: string
    justifyContent?: string
}

const props = withDefaults(defineProps<Props>(), {
    size: 32,
    bg: '#000',
    pathFill: '#f59e0b',
    alignItems: 'center',
    justifyContent: 'space-around'
})

const fontSizeStyle = computed(() => ({
    fontSize: `${Number(props.size) - 2}px`
}))
</script>

<template>
    <div
        class="social-block"
        :style="`align-items: ${alignItems}; justify-content: ${justifyContent}`"
    >
        <a
            href="https://www.instagram.com/vaslovivtsi.school/"
            target="_blank"
            class="social-link"
        >
            <i
                class="fab fa-instagram"
                :style="fontSizeStyle"
            ></i>
        </a>

        <a
            href="https://facebook.com"
            target="_blank"
            class="social-link"
        >
            <i
                class="fab fa-facebook"
                :style="fontSizeStyle"
            ></i>
        </a>

        <a
            href="https://nz.ua/school/wall?id=5561"
            target="_blank"
            class="social-link"
        >
            <NzUaIcon :size="size" :bg="bg" :path-fill="pathFill"/>
        </a>
    </div>
</template>

<style scoped lang="scss">
.social-block {
    display: flex;
    width: 100%;
}

.social-link {
    display: flex;
    align-items: center;
    text-decoration: none;
    color: #000;
}

i {
    transition: all 0.3s ease;
}

.fa-instagram {
    @media (max-width: $breakpoint-md) {
        background: radial-gradient(
                circle at 30% 107%,
                #fdf497 0%,
                #fdf497 5%,
                #fd5949 45%,
                #d6249f 60%,
                #285aeb 90%
        );

        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;

        filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
    }

    &:hover {
        transform: translateY(-3px);

        background: radial-gradient(
                circle at 30% 107%,
                #fdf497 0%,
                #fdf497 5%,
                #fd5949 45%,
                #d6249f 60%,
                #285aeb 90%
        );

        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;

        filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
    }
}

.fa-facebook {
    @media (max-width: $breakpoint-md) {
        color: #0064E0;
    }

    &:hover {
        transform: translateY(-3px);
        color: #0064E0;
    }
}
</style>
