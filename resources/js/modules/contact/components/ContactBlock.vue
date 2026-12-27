<script setup lang="ts">
import {useContactStore} from "@/modules/contact/stores/contactStore";
import {storeToRefs} from "pinia";
import {onMounted, ref} from "vue";
import {EmptyState} from "@/modules/app/components";

const contactStore = useContactStore()
const {contact} = storeToRefs(contactStore)

const isLoaded = ref(false)

onMounted(async () => {
    await contactStore.getContact()
    isLoaded.value = true
})
</script>

<template>
    <EmptyState
        v-if="isLoaded && !contact"
        title="Контакти зараз недоступні"
        text="Спробуйте оновити сторінку пізніше"
    />
    <ul v-else class="contacts-block">
        <li><span>Код ЄДРПОУ:</span> <strong>{{ contact?.code_edrpou }}</strong></li>
        <li><span>Поштовий індекс:</span> <strong>{{ contact?.zip_code }}</strong></li>
        <li><span>Адреса:</span> <strong>{{ contact?.address }}</strong></li>
        <li><span>Графік роботи:</span> <strong>{{ contact?.schedule }}</strong></li>
        <li><span>E-Mail адреса:</span> <strong>{{ contact?.email }}</strong></li>
        <li><span>Контактний телефон:</span> <strong>{{ contact?.phone_number }}</strong></li>
        <li><span>Керівник установи:</span> <strong>{{ contact?.head_institution }}</strong></li>
    </ul>
</template>

<style scoped lang="scss">
.contacts-block {
    display: flex;
    flex-direction: column;
    gap: $space-4;

    li {
        display: flex;
        flex-wrap: wrap;
        font-size: $font-size-md;

        @media (max-width: $breakpoint-md) {
            flex-direction: column;
            font-size: $font-size-lg;
        }

        span {
            color: $color-gray-600;
            margin-right: $space-2;
        }

        strong {
            // Резерв рядка, поки контакти вантажаться: на мобільному значення стоїть окремим рядком, і порожній
            // <strong> спершу мав нульову висоту, а потім розсував сторінку (зсув розмітки 0.17)
            min-height: 1lh;
            font-weight: 600;
            color: $color-black;
        }
    }
}
</style>
