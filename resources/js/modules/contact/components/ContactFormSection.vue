<script setup lang="ts">
import {vMaska} from "maska/vue"
import {useContactStore} from "@/modules/contact/stores/contactStore"
import {nextTick, onUnmounted, reactive, ref} from "vue"
import {useNotify} from '@/modules/app/composables/useNotify'
import {holdRecaptcha, loadRecaptcha, releaseRecaptcha, useRecaptcha} from '@/modules/app/composables/useRecaptcha'
import {hasPendingNavigation} from '@/modules/app/utils/pendingNavigation'
import {BaseSection} from "@/modules/app/components";
import FormGroup from "./formBlocks/FormGroup.vue";
import Textarea from "./formBlocks/Textarea.vue";

const {successNotify, errorNotify} = useNotify()
const {executeRecaptcha} = useRecaptcha()

const contactStore = useContactStore()
const errors = ref<Record<string, string[]>>({})
const isSubmitting = ref(false)

const form = reactive({
    name: '',
    email: '',
    phone: '',
    message: ''
})

const clearForm = () => {
    form.name = ''
    form.email = ''
    form.phone = ''
    form.message = ''
}

// reCAPTCHA v3 (~250 КБ скриптів Google) вантажимо, коли користувач почав заповнювати форму, а не з відкриттям
// сторінки: так вона ще встигає оцінити поведінку до відправки, а відвідувачі без форми її не завантажують.
// Якщо відправка станеться раніше, executeRecaptcha дочекається того самого завантаження. Помилку завантаження тут
// не показуємо: про неї повідомить відправка
const onFormFocus = () => {
    if (window.recaptchaSiteKey) {
        loadRecaptcha(window.recaptchaSiteKey).catch(() => undefined)
    }
}

// Відвідувач пішов зі сторінки, поки повідомлення надсилалося: помилок під полями він уже не побачить
let isLeft = false

holdRecaptcha()

onUnmounted(() => {
    isLeft = true

    // Повідомлення ще надсилається: reCAPTCHA звільнить handleSubmit
    if (!isSubmitting.value) releaseRecaptcha()
})

const submitFeedback = async () => {
    const token = await executeRecaptcha('feedback_submit')

    if (!token) return

    errors.value = {}

    const result = await contactStore.sendFeedback({
        ...form,
        captcha: token
    })

    errors.value = result.errors

    if (result.isSent) {
        successNotify('Дякуємо! Повідомлення успішно надіслано!')
        clearForm()
    } else if (errors.value.captcha?.length) {
        // Поля captcha у формі немає: відмову reCAPTCHA показуємо повідомленням, інакше кнопка нічого не відповідає
        errorNotify(errors.value.captcha[0])
    } else if (Object.keys(errors.value).length === 0) {
        errorNotify('Сталася помилка на сервері. Спробуйте пізніше.')
    } else if (isLeft || hasPendingNavigation()) {
        errorNotify('Повідомлення не надіслано: форму заповнено з помилками.')
    }
}

// Кнопка блокується ще до токена: скрипт reCAPTCHA може вантажитися кілька секунд, і повторний клік надіслав би
// друге повідомлення
const handleSubmit = async () => {
    if (isSubmitting.value) return

    const focused = document.activeElement

    isSubmitting.value = true

    try {
        await submitFeedback()
    } finally {
        isSubmitting.value = false

        if (isLeft) releaseRecaptcha()

        await nextTick()

        // Заблоковане на час відправки поле губить фокус: повертаємо, якщо відвідувач не перейшов деінде
        if (focused instanceof HTMLElement && document.activeElement === document.body) {
            focused.focus({preventScroll: true})
        }
    }
}
</script>

<template>
    <BaseSection>
        <h2 class="heading-line">Контактна форма</h2>

        <form @submit.prevent="handleSubmit" @focusin.once="onFormFocus" class="contact-form">
            <!-- Після відправки форма очищається: текст, дописаний тим часом, зник би ненадісланим -->
            <fieldset :disabled="isSubmitting" class="contents">
                <FormGroup
                    id="name"
                    label="Прізвище та ініціали"
                    :is-required="true"
                    placeholder="Введіть дані"
                    v-model="form.name"
                    :errors="errors.name"
                />

                <FormGroup
                    id="email"
                    type="email"
                    label="Адреса електронної пошти"
                    :is-required="true"
                    placeholder="Введіть дані"
                    v-model="form.email"
                    :errors="errors.email"
                />

                <!-- Директива на компоненті: maska сама знаходить input усередині -->
                <FormGroup
                    v-maska="'+38 (###) ###-##-##'"
                    id="phone"
                    label="Контактний телефон"
                    placeholder="+38 (0__) ___-__-__"
                    v-model="form.phone"
                    :errors="errors.phone"
                />

                <Textarea
                    v-model="form.message"
                    :errors="errors.message"
                />

                <button
                    type="submit"
                    class="el-button el-button--warning is-round"
                >
                    <span v-if="isSubmitting">Надсилання...</span>
                    <span v-else>Надіслати</span>
                </button>
            </fieldset>
        </form>
    </BaseSection>
</template>

<style scoped lang="scss">
.contact-form {
    display: flex;
    flex-direction: column;
    gap: $space-4;
    font-family: $font-main;
    width: 100%;

    button {
        width: 363px;
        height: 48px;

        @media (max-width: $breakpoint-md) {
            width: 100%;
        }
    }
}
</style>
