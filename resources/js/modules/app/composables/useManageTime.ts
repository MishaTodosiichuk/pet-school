export const timeToMinutes = (timeStr: string): number => {
    const [hours, minutes] = timeStr.split(':').map(Number)
    return hours * 60 + minutes
}

// Розклад дзвінків — за часом школи, а не за часовим поясом пристрою відвідувача.
// hourCycle 'h23': опівночі година "00", а не "24"
const schoolTimeFormat = new Intl.DateTimeFormat('uk-UA', {
    timeZone: 'Europe/Kyiv',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
})

export const getNowMinutes = (now: Date = new Date()): number => {
    const parts = schoolTimeFormat.formatToParts(now)
    const hours = Number(parts.find(part => part.type === 'hour')?.value)
    const minutes = Number(parts.find(part => part.type === 'minute')?.value)
    return hours * 60 + minutes
}
