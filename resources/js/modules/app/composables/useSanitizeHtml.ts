import DOMPurify from 'dompurify'

/**
 * HTML новин і блоків сторінок приходить із редактора Summernote в адмінці й виводиться через v-html. Санітизація
 * прибирає скрипти, обробники подій і javascript:-посилання, якщо акаунт адміна чи база будуть скомпрометовані.
 *
 * Summernote вставляє відео як iframe, тож iframe дозволено, але лише з адресою вбудованого плеєра YouTube чи Vimeo.
 */
const ALLOWED_IFRAME_SRC = /^(https?:)?\/\/(www\.)?(youtube\.com|youtube-nocookie\.com)\/embed\/|^(https?:)?\/\/player\.vimeo\.com\/video\//

const VIDEO_BUTTON_CLASS = 'rich-text-video'

interface RichTextContext {
    // Назва новини, блоку чи сторінки: з неї складаються підписи фото й відео, яких редактор не додає
    label?: string | null
    // Рівень заголовка, під яким стоїть текст
    headingLevel?: number
}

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

/**
 * У редакторі рівень заголовка обирають за розміром шрифту (h5 одразу після h1). Тег і вигляд лишаються, а рівень для
 * екранних читалок іде без пропусків. Заголовок без тексту (порожній рядок, фото) заголовком не оголошується.
 */
const fixHeadingLevels = (root: HTMLElement, parentLevel: number) => {
    let previous = parentLevel

    root.querySelectorAll('h1, h2, h3, h4, h5, h6').forEach((heading) => {
        if (!heading.textContent?.trim()) {
            heading.setAttribute('role', 'presentation')

            return
        }

        const tagLevel = Number(heading.tagName[1])
        const level = Math.max(parentLevel + 1, Math.min(tagLevel, previous + 1))

        if (level !== tagLevel) heading.setAttribute('aria-level', String(level))

        previous = level
    })
}

const addMissingAlts = (root: HTMLElement, label: string) => {
    const images = root.querySelectorAll('img:not([alt])')

    images.forEach((image, index) => {
        image.setAttribute('alt', label && images.length > 1 ? `${label}, фото ${index + 1}` : label)
    })
}

// Лише фото з розмірами: без них місце під фото з'являється після завантаження, і розгорнутий блок обрізав би вміст
const lazyLoadImages = (root: HTMLElement) => {
    root.querySelectorAll('img[width][height]').forEach((image) => image.setAttribute('loading', 'lazy'))
}

/**
 * Посилання, вставлене голою адресою: текст без https://, а обгортка google.com/url (з'являється після копіювання з
 * Google Документів) замінюється справжньою адресою.
 */
const cleanUrlLinks = (root: HTMLElement) => {
    root.querySelectorAll('a[href]').forEach((link) => {
        const text = link.textContent?.trim() ?? ''

        if (!/^https?:\/\/\S+$/i.test(text) || !URL.canParse(text)) return

        const url = new URL(text)
        const target = url.hostname === 'www.google.com' && url.pathname === '/url' ? url.searchParams.get('q') : null

        if (target && /^https?:\/\//i.test(target) && link.getAttribute('href') === text) {
            link.setAttribute('href', target)
            link.textContent = target.replace(/^https?:\/\//i, '').replace(/\/$/, '')

            return
        }

        link.textContent = text.replace(/^https?:\/\//i, '').replace(/\/$/, '')
    })
}

/**
 * Замість плеєра — кнопка з прев'ю: плеєр YouTube важить понад 1 МБ і ставить сторонні cookie ще до перегляду.
 * Плеєр з'являється після кліку (playVideo).
 */
const replaceVideosWithButtons = (root: HTMLElement, label: string) => {
    root.querySelectorAll('iframe').forEach((iframe) => {
        const src = iframe.getAttribute('src') ?? ''
        const button = root.ownerDocument.createElement('button')

        button.type = 'button'
        button.className = VIDEO_BUTTON_CLASS
        button.dataset.videoSrc = src
        button.dataset.videoTitle = label ? `Відео: ${label}` : 'Відео'
        button.setAttribute('aria-label', label ? `Відтворити відео: ${label}` : 'Відтворити відео')

        const youtubeId = src.match(/\/embed\/([\w-]{11})(?![\w-])/)?.[1]

        if (youtubeId) {
            const preview = root.ownerDocument.createElement('img')

            preview.setAttribute('src', `https://i.ytimg.com/vi/${youtubeId}/hqdefault.jpg`)
            preview.setAttribute('alt', '')
            preview.setAttribute('width', '480')
            preview.setAttribute('height', '360')
            preview.setAttribute('loading', 'lazy')
            button.append(preview)
        }

        iframe.replaceWith(button)
    })
}

export const sanitizeHtml = (
    html: string | null | undefined,
    {label, headingLevel = 1}: RichTextContext = {},
): string => {
    const root = DOMPurify.sanitize(html ?? '', {
        ADD_TAGS: ['iframe'],
        ADD_ATTR: ['allowfullscreen', 'frameborder', 'target'],
        FORBID_ATTR: ['srcdoc'],
        // ARIA потрапляє в текст разом зі вставленим з інших сайтів і посилається на елементи, яких тут немає
        ALLOW_ARIA_ATTR: false,
        RETURN_DOM: true,
    }) as HTMLElement

    fixHeadingLevels(root, headingLevel)
    addMissingAlts(root, label ?? '')
    lazyLoadImages(root)
    cleanUrlLinks(root)
    replaceVideosWithButtons(root, label ?? '')

    return root.innerHTML
}

/**
 * Обробник кліку для контейнера з sanitizeHtml: замінює кнопку відео плеєром. Адреса перевіряється ще раз: data-атрибут
 * міг прийти і з самого тексту.
 */
export const playVideo = (event: MouseEvent) => {
    const button = event.target instanceof Element
        ? event.target.closest<HTMLElement>(`.${VIDEO_BUTTON_CLASS}`)
        : null
    const src = button?.dataset.videoSrc ?? ''

    if (!button || !ALLOWED_IFRAME_SRC.test(src)) return

    const url = new URL(src, window.location.href)
    url.protocol = 'https:'
    url.searchParams.set('autoplay', '1')

    // Плеєр YouTube без сторонніх cookie
    if (/(^|\.)youtube\.com$/.test(url.hostname)) url.hostname = 'www.youtube-nocookie.com'

    const iframe = document.createElement('iframe')

    iframe.src = url.href
    iframe.title = button.dataset.videoTitle ?? 'Відео'
    iframe.width = '640'
    iframe.height = '360'
    iframe.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture'

    button.replaceWith(iframe)
    iframe.focus()
}
