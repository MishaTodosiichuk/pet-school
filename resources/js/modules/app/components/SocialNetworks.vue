<script setup lang="ts">
import {computed} from 'vue'
import NzUaIcon from './NzUaIcon.vue'
import FaIcon from './FaIcon.vue'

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

// Градієнт Instagram задається всередині SVG; id унікальний, бо блок соцмереж є на сторінці кілька разів
const instagramGradientId = `instagram-gradient-${Math.random().toString(36).slice(2)}`

const fontSizeStyle = computed(() => ({
    fontSize: `${Number(props.size) - 2}px`,
    '--instagram-gradient': `url(#${instagramGradientId})`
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
            aria-label="Instagram"
        >
            <FaIcon
                name="instagram"
                class="fa-instagram"
                :style="fontSizeStyle"
            />
        </a>

        <a
            href="https://nz.ua/school/wall?id=5561"
            target="_blank"
            class="social-link"
            aria-label="Нові Знання"
        >
            <NzUaIcon :size="size" :bg="bg" :path-fill="pathFill"/>
        </a>

        <svg class="social-defs" aria-hidden="true" focusable="false">
            <defs>
                <radialGradient :id="instagramGradientId" cx="30%" cy="107%" r="130%">
                    <stop offset="0%" stop-color="#fdf497"/>
                    <stop offset="5%" stop-color="#fdf497"/>
                    <stop offset="45%" stop-color="#fd5949"/>
                    <stop offset="60%" stop-color="#d6249f"/>
                    <stop offset="90%" stop-color="#285aeb"/>
                </radialGradient>
            </defs>
        </svg>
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

.social-defs {
    position: absolute;
    width: 0;
    height: 0;
}

.fa-instagram {
    @media (max-width: $breakpoint-md) {
        filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));

        :deep(svg) {
            fill: var(--instagram-gradient);
        }
    }

    &:hover {
        transform: translateY(-3px);
        filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));

        :deep(svg) {
            fill: var(--instagram-gradient);
        }
    }
}
</style>
