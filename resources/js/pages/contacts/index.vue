<script setup lang="ts">

import {ContactBlock} from "@/modules/contact/components";
import {ContactFormSection} from "@/modules/contact/components";
import {BaseLine, BaseSection, Breadcrumbs, MapSection} from "@/modules/app/components";

</script>

<template>
    <Breadcrumbs :items="[{title: 'Контакти'}]"/>
    <BaseSection>
        <h1 class="heading-line">Контактна інформація</h1>

        <ContactBlock/>
    </BaseSection>

    <BaseLine />

    <ContactFormSection/>

    <BaseLine />

    <MapSection/>
</template>
