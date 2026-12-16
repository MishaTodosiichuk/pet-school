/**
 * PDF браузер показує вбудовано (в iframe), а Word/Excel в iframe завантажує файлом: для них — посилання.
 * Спільне для окремого блоку й блоку-акордеону, щоб вони показували документ однаково.
 */
export const isPdfFile = (filePath: string | null | undefined): boolean => {
    return !!filePath?.toLowerCase().endsWith('.pdf')
}
