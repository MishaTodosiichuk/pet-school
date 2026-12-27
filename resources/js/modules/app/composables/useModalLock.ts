import { watch, onMounted, onUnmounted, type Ref } from 'vue';

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), textarea:not([disabled]), [tabindex="0"]';

/**
 * Модальне вікно: блокує прокрутку сторінки, закривається на Escape, тримає фокус (Tab) у собі й після закриття
 * повертає його на елемент, з якого вікно відкрили. container — корінь вікна з tabindex="-1".
 *
 * focusModal переводить фокус у вікно: викликати після анімації появи (@after-enter), бо до того вікно ще приховане
 * (visibility: hidden) і фокус не приймає.
 */
export function useModalLock(isOpen: Ref<boolean>, onClose: () => void, container: Ref<HTMLElement | null>) {
    let previouslyFocused: HTMLElement | null = null;

    const focusModal = () => container.value?.focus({preventScroll: true});

    const trapFocus = (e: KeyboardEvent) => {
        if (!container.value) return;

        // Видимі на екрані: згорнуті підменю й приховані кнопки фокус не приймають
        const items = Array.from(container.value.querySelectorAll<HTMLElement>(FOCUSABLE))
            .filter(item => item.getClientRects().length > 0);

        if (!items.length) {
            e.preventDefault();
            focusModal();

            return;
        }

        const first = items[0];
        const last = items[items.length - 1];
        const active = document.activeElement;
        const isInside = active !== container.value && container.value.contains(active);

        if (e.shiftKey ? !isInside || active === first : !isInside || active === last) {
            e.preventDefault();
            (e.shiftKey ? last : first).focus();
        }
    };

    const handleKeyDown = (e: KeyboardEvent) => {
        if (!isOpen.value) return;

        if (e.key === 'Escape') onClose();
        if (e.key === 'Tab') trapFocus(e);
    };

    // Без immediate: вікно, створене закритим (лайтбокс після завантаження фото), зняло б блокування відкритого меню
    watch(isOpen, (val) => {
        document.body.style.overflow = val ? 'hidden' : '';

        if (val) {
            previouslyFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        } else {
            previouslyFocused?.focus({preventScroll: true});
            previouslyFocused = null;
        }
    });

    onMounted(() => {
        window.addEventListener('keydown', handleKeyDown);
    });

    onUnmounted(() => {
        // Закрите вікно прокрутку не блокувало: її може тримати інше, відкрите
        if (isOpen.value) document.body.style.overflow = '';
        window.removeEventListener('keydown', handleKeyDown);
    });

    return {focusModal};
}
