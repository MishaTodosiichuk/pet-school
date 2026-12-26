import uk from 'element-plus/es/locale/lang/uk'

// Українська локаль Element Plus неповна: підписи для екранних читалок у ній лишилися англійськими
export const elementLocale = {
    ...uk,
    el: {
        ...uk.el,
        datepicker: {
            ...uk.el.datepicker,
            dateTablePrompt: 'Виберіть день місяця стрілками й клавішею Enter',
            monthTablePrompt: 'Виберіть місяць стрілками й клавішею Enter',
            yearTablePrompt: 'Виберіть рік стрілками й клавішею Enter',
            selectedDate: 'Вибрана дата',
        },
        pagination: {
            ...uk.el.pagination,
            page: 'Сторінка',
            prev: 'Попередня сторінка',
            next: 'Наступна сторінка',
            currentPage: 'сторінка {pager}',
            prevPages: 'Попередні сторінки: {pager}',
            nextPages: 'Наступні сторінки: {pager}',
        },
    },
}
