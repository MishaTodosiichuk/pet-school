// Назва сайту з welcome.blade.php (APP_NAME)
const siteTitle = document.title

/**
 * Заголовок вкладки: «Назва сторінки — назва сайту», а без назви — лише назва сайту. Сталі назви задає маршрут
 * (meta.title), назви новин та інфосторінок — самі сторінки після завантаження.
 */
export const setPageTitle = (title?: string) => {
    document.title = title ? `${title} — ${siteTitle}` : siteTitle
}
