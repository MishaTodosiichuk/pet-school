<script setup lang="ts">
import {computed} from "vue"
import FormGroup from "./FormGroup.vue"

const model = defineModel<string>({default: ''})

withDefaults(defineProps<{
    errors?: string[]
    maxLength?: number
}>(), {
    errors: () => [],
    maxLength: 2000
})

const countChar = computed(() => model.value.length)
</script>

<template>
    <FormGroup id="message" label="Текст повідомлення" :is-required="true" :errors="errors">
        <template #default="{errorsId, isInvalid}">
            <div class="textarea-wrapper">
                <textarea
                    id="message"
                    v-model="model"
                    placeholder="Ваше повідомлення..."
                    :maxlength="maxLength"
                    :aria-invalid="isInvalid"
                    :aria-describedby="errorsId"
                ></textarea>

                <div
                    class="char-counter"
                    :class="{ 'at-limit': countChar >= maxLength }"
                >
                    {{ countChar }} / {{ maxLength }}
                </div>
            </div>
        </template>
    </FormGroup>
</template>

<style scoped lang="scss">
.textarea-wrapper {
    position: relative;
    display: flex;
    flex-direction: column;

    // Рамку й кольори поля задає FormGroup; тут — висота й місце під лічильник
    textarea {
        min-height: 120px;
        padding-bottom: $space-8 !important;
    }

    .char-counter {
        position: absolute;
        bottom: $space-2;
        right: $space-3;
        font-size: $font-size-sm;
        font-family: $font-main;
        color: $color-gray-500;
        pointer-events: none;
        transition: color 0.3s ease;

        &.at-limit {
            color: $color-error;
            font-weight: 600;
        }
    }
}
</style>
