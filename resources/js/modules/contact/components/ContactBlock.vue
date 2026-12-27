<script setup lang="ts">
import {useContactStore} from "@/modules/contact/stores/contactStore";
import {storeToRefs} from "pinia";
import {computed, onMounted, ref} from "vue";
import {EmptyState, Skeleton} from "@/modules/app/components";
import {useGsapTransition} from "@/modules/app/composables";

const contactStore = useContactStore()
const {contact} = storeToRefs(contactStore)

const isLoaded = ref(false)
const {onEnter} = useGsapTransition('fade')

const rows = computed(() => [
    {label: 'Код ЄДРПОУ', value: contact.value?.code_edrpou},
    {label: 'Поштовий індекс', value: contact.value?.zip_code},
    {label: 'Адреса', value: contact.value?.address},
    {label: 'Графік роботи', value: contact.value?.schedule},
    {label: 'E-Mail адреса', value: contact.value?.email},
    {label: 'Контактний телефон', value: contact.value?.phone_number},
    {label: 'Керівник установи', value: contact.value?.head_institution},
])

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
        <li v-for="row in rows" :key="row.label">
            <span>{{ row.label }}:</span>
            <Transition :css="false" @enter="onEnter">
                <strong v-if="contact">{{ row.value }}</strong>
                <Skeleton v-else class="h-[1lh] w-48"/>
            </Transition>
        </li>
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
            // Порожнє значення теж займає рядок, як і його скелетон: на мобільному воно стоїть окремим рядком, і
            // порожній <strong> з нульовою висотою зсував би сторінку
            min-height: 1lh;
            font-weight: 600;
            color: $color-black;
        }
    }
}
</style>
