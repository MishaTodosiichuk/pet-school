import DOMPurify from 'dompurify'

/**
 * HTML новин і блоків сторінок приходить із редактора Summernote в адмінці й виводиться через v-html. Санітизація
 * прибирає скрипти, обробники подій і javascript:-посилання, якщо акаунт адміна чи база будуть скомпрометовані.
 *
 * Summernote вставляє відео як iframe, тож iframe дозволено, але лише з адресою вбудованого плеєра YouTube чи Vimeo.
 */
const ALLOWED_IFRAME_SRC = /^(https?:)?\/\/(www\.)?(youtube\.com|youtube-nocookie\.com)\/embed\/|^(https?:)?\/\/player\.vimeo\.com\/video\//

DOMPurify.addHook('afterSanitizeAttributes', (node) => {
    if (node.tagName === 'IFRAME' && !ALLOWED_IFRAME_SRC.test(node.getAttribute('src') ?? '')) {
        node.remove()

        return
    }

    // Посилання в нову вкладку не отримують доступ до window.opener сайту
    if (node.tagName === 'A' && node.getAttribute('target') === '_blank') {
        node.setAttribute('rel', 'noopener noreferrer')
    }
})

export const sanitizeHtml = (html: string | null | undefined): string => {
    return DOMPurify.sanitize(html ?? '', {
        ADD_TAGS: ['iframe'],
        ADD_ATTR: ['allowfullscreen', 'frameborder', 'target'],
        FORBID_ATTR: ['srcdoc'],
    })
}
