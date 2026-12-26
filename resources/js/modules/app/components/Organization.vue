<script setup lang="ts">

import BaseLine from "./BaseLine.vue";

// Логотипи лежать у public/images/organizations, щоб не залежати від чужих серверів
const organizations = [
    {
        href: 'https://mon.gov.ua/ua',
        src: '/images/organizations/mon.png',
        alt: 'Міністерство освіти і науки України',
        width: '250px',
        height: '76px',
    },
    {
        href: 'https://nz.ua/',
        src: '/images/organizations/nz-ua.png',
        alt: 'Нові Знання',
        width: '250px',
        height: '162px',
    },
    {
        href: 'https://doncv.gov.ua/',
        src: '/images/organizations/doncv.png',
        alt: 'Департамент освіти і науки Чернівецької ОВА',
        width: '250px',
        height: '136px',
    },
    {
        href: 'https://lms.e-school.net.ua/',
        src: '/images/organizations/e-school.png',
        alt: 'Всеукраїнська школа онлайн',
        width: '250px',
        height: '45px',
    },
    {
        href: 'https://osvita.ua',
        src: '/images/organizations/osvita-ua.jpg',
        alt: 'Освіта.ua',
        width: '250px',
        // Пропорція файлу 500×168: висота 76px сплющувала логотип
        height: '84px',
    }
]
</script>

<template>
    <section class="organizations">
        <BaseLine/>
        <template v-for="organization in organizations" :key="organization.src">
            <a rel="nofollow" :href="organization.href" target="_blank">
                <img
                    loading="lazy"
                    :alt="organization.alt"
                    :src="organization.src"
                    :style="`width: ${organization.width}; height: ${organization.height};`">
            </a>
            <BaseLine/>
        </template>
    </section>
</template>

<style scoped lang="scss">
.organizations {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: $space-4;
    margin-top: $space-8;

    a {
        cursor: pointer;
        transition: 0.3s ease;

        &:hover {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        img {
            @media (max-width: $breakpoint-md) {
                width: 90% !important;
                height: auto !important;
                margin: 0 auto;
            }
        }
    }
}
</style>
