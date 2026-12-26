// noopener: вікно соцмережі не отримує window.opener і не може підмінити сторінку сайту (reverse tabnabbing)
export const useShare = () => {
    const share = (type: 'facebook' | 'telegram' | 'viber' | 'print', newsTitle: string) => {
        const url: string = encodeURIComponent(window.location.href)
        const title: string = encodeURIComponent(newsTitle ?? '')

        switch (type) {
            case 'facebook': {
                window.open(
                    `https://www.facebook.com/sharer/sharer.php?u=${url}`,
                    '_blank',
                    'noopener'
                )
                break
            }
            case 'telegram': {
                window.open(
                    `https://t.me/share/url?url=${url}&text=${title}`,
                    '_blank',
                    'noopener'
                )
                break
            }
            case 'viber': {
                window.open(
                    `viber://forward?text=${title}%20${url}`,
                    '_blank',
                    'noopener'
                )
                break
            }
            case 'print': {
                window.print()
                break
            }
        }
    }
    return { share }
}
