<script setup lang="ts">
import {computed} from "vue"

const model = defineModel<string>({default: ''})

const props = withDefaults(defineProps<{
    id: string,
    type?: string,
    label: string,
    isRequired?: boolean,
    placeholder?: string,
    errors?: string[]
}>(), {
    type: 'text',
    isRequired: false,
    placeholder: '',
    errors: () => [],
})

// Зв'язок поля з його помилками для екранних читалок
const errorsId = computed(() => props.errors.length ? `${props.id}-errors` : undefined)
const isInvalid = computed(() => props.errors.length > 0)
</script>

<template>
    <div class="form-group" :class="{ 'has-error': isInvalid }">
        <label :for="id">
            {{ label }} <span v-if="isRequired">*</span>
        </label>

        <!-- Слот — для поля, відмінного від input (наприклад, textarea) -->
        <slot :errors-id="errorsId" :is-invalid="isInvalid">
            <input
                :type="type"
                :id="id"
                v-model="model"
                :placeholder="placeholder"
                :aria-invalid="isInvalid"
                :aria-describedby="errorsId"
            >
        </slot>

        <div v-if="isInvalid" :id="errorsId" class="flex flex-col gap-1">
            <span v-for="error in errors" :key="error" class="error-msg">
                {{ error }}
            </span>
        </div>
    </div>
</template>

<style scoped lang="scss">
.form-group {
    display: flex;
    flex-direction: column;
    gap: $space-1;

    label {
        color: $color-gray-700;
        font-weight: 500;

        span {
            color: $color-error;
        }
    }

    input,
    :slotted(textarea) {
        padding: $space-3;
        border: 1px solid $color-gray-300;
        border-radius: $space-2;
        font-family: inherit;
        outline: none;
        transition: border-color 0.3s;

        &:focus {
            border-color: $color-primary;
        }
    }

    .error-msg {
        color: $color-error;
        font-size: $font-size-sm;
    }

    &.has-error {
        input,
        :slotted(textarea) {
            border-color: $color-error;
        }
    }
}
</style>
