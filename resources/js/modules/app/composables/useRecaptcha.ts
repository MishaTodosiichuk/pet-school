import {useNotify} from '@/modules/app/composables/useNotify'

declare global {
    interface Window {
        grecaptcha?: {
            ready: (cb: () => void) => void
            execute: (siteKey: string, options: { action: string }) => Promise<string>
        }
        recaptchaSiteKey?: string
    }
}

// Одне завантаження на сторінку: форма починає вантажити скрипт за фокусом, а відправка до його завантаження чекає на
// той самий проміс, а не додає другий <script>.
let loading: Promise<void> | null = null

export const loadRecaptcha = (siteKey: string): Promise<void> => {
    loading ??= new Promise<void>((resolve, reject) => {
        if (window.grecaptcha) {
            resolve();
            return;
        }

        const script = document.createElement('script');
        script.src = `https://www.google.com/recaptcha/api.js?render=${siteKey}`;
        script.async = true;
        script.defer = true;
        script.onload = () => {
            window.grecaptcha?.ready(() => resolve());
        };
        // Скрипт заблоковано або немає мережі: без reject відправка форми чекала б вічно. Наступна спроба вантажить
        // скрипт заново
        script.onerror = () => {
            script.remove();
            loading = null;
            reject(new Error('reCAPTCHA script failed to load'));
        };
        document.head.appendChild(script);
    });

    return loading;
};

export const removeRecaptcha = () => {
    loading = null;

    const script = document.querySelector(`script[src*="recaptcha/api.js"]`);
    if (script) script.remove();

    const badge = document.querySelector('.grecaptcha-badge');
    if (badge) badge.remove();

    delete window.grecaptcha;
};

export function useRecaptcha() {
    const {errorNotify} = useNotify()

    const executeRecaptcha = async (action: string): Promise<string | null> => {
        try {
            const siteKey = window.recaptchaSiteKey

            if (!siteKey) {
                errorNotify('reCAPTCHA siteKey не вказано')
                return null
            }

            await loadRecaptcha(siteKey)

            if (!window.grecaptcha) {
                errorNotify('Сервіс reCAPTCHA недоступний')
                return null
            }

            return await window.grecaptcha.execute(siteKey, {action})
        } catch (error) {
            errorNotify('Помилка під час виконання reCAPTCHA')
            return null
        }
    }

    return {
        executeRecaptcha,
        loadRecaptcha,
        removeRecaptcha
    }
}
