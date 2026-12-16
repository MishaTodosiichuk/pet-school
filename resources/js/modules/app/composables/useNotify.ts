import {ElNotification} from 'element-plus'
import 'element-plus/es/components/notification/style/css'
import {h} from 'vue'

export function useNotify() {
    const successNotify = (message: string, title: string = 'Успішно') => {
        ElNotification({
            title,
            message: h('span', {class: 'notify-message notify-message--success'}, message),
            type: 'success',
            duration: 3000,
            position: 'bottom-right'
        })
    }

    const errorNotify = (message: string, title: string = 'Помилка') => {
        ElNotification({
            title,
            message: h('span', {class: 'notify-message notify-message--error'}, message),
            type: 'error',
            duration: 5000,
            position: 'bottom-right'
        })
    }

    const infoNotify = (message: string, title: string = 'Інформація') => {
        ElNotification({
            title,
            message: h('span', {class: 'notify-message notify-message--info'}, message),
            type: 'info',
            position: 'bottom-right'
        })
    }

    return {
        successNotify,
        errorNotify,
        infoNotify
    }
}
