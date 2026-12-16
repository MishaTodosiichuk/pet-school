<script setup lang="ts">
import {TopNavbar} from "@/modules/menu/components";
import {useGsapTransition} from "@/modules/app/composables/useGsapTransition";

const pageTransition = useGsapTransition('fadeUp');
</script>

<template>
    <div class="main-content">
        <TopNavbar/>
        <div class="main-content__block">
            <RouterView v-slot="{Component, route}">
                <!-- Обгортка дає один корінь: частина сторінок має кілька кореневих вузлів -->
                <Transition mode="out-in" :css="false" v-bind="pageTransition">
                    <div :key="route.path">
                        <component :is="Component"/>
                    </div>
                </Transition>
            </RouterView>
        </div>
    </div>


</template>
