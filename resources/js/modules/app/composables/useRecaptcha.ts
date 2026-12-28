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

const LOAD_TIMEOUT_MS = 15_000

export const loadRecaptcha = (siteKey: string): Promise<void> => {
    if (loading) return loading;

    const promise = new Promise<void>((resolve, reject) => {
        if (window.grecaptcha) {
            resolve();
            return;
        }

        const script = document.createElement('script');
        script.src = `https://www.google.com/recaptcha/api.js?render=${siteKey}`;
        script.async = true;
        script.defer = true;

        // Скрипт заблоковано, підмінено порожнім, він не довантажив свою частину або немає мережі: без reject
        // відправка форми чекала б вічно. Наступна спроба вантажить скрипт заново. Скидаємо лише власне завантаження:
        // якщо форму тим часом розмонтували й змонтували знову, loading і grecaptcha вже належать новому
        const fail = () => {
            clearTimeout(timeout);
            script.remove();

            if (loading === promise) {
                loading = null;
                delete window.grecaptcha;
            }

            reject(new Error('reCAPTCHA script failed to load'));
        };
        const timeout = setTimeout(fail, LOAD_TIMEOUT_MS);

        script.onload = () => {
            if (!window.grecaptcha) {
                fail();
                return;
            }

            window.grecaptcha.ready(() => {
                clearTimeout(timeout);
                resolve();
            });
        };
        script.onerror = fail;
        document.head.appendChild(script);
    });

    loading = promise;

    return promise;
};

const removeRecaptcha = () => {
    loading = null;

    const script = document.querySelector(`script[src*="recaptcha/api.js"]`);
    if (script) script.remove();

    const badge = document.querySelector('.grecaptcha-badge');
    if (badge) badge.remove();

    delete window.grecaptcha;
};

// Скільки форм зараз потребують reCAPTCHA. Форма, з якої пішли під час відправки, теж рахується: без скрипта й бейджа
// Google не видасть токен, і повідомлення мовчки не надіслалося б
let holders = 0;

export const holdRecaptcha = () => {
    holders++;
};

/** Скрипт і бейдж прибираються, коли reCAPTCHA не потрібна вже жодній формі. */
export const releaseRecaptcha = () => {
    holders--;

    if (holders === 0) removeRecaptcha();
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
        executeRecaptcha
    }
}
