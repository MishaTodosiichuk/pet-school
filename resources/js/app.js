import './bootstrap';
import { createApp } from 'vue'
import { createPinia } from 'pinia'
// Компоненти Element Plus імпортуються в місцях використання разом зі своїми стилями. Стилі кнопки — глобально:
// шаблони ставлять класи el-button на звичайні <button>/<a>.
import 'element-plus/es/components/button/style/css'
// Шрифт лежить у бандлі, а не на CDN: зовнішній CSS блокував рендер. Браузер вантажить лише потрібні підмножини
// (unicode-range), font-display: swap
import '@fontsource/instrument-sans/400.css'
import '@fontsource/instrument-sans/500.css'
import '@fontsource/instrument-sans/600.css'
// 700 — для заголовків (font-weight: bold), інакше браузер малює штучне напівжирне
import '@fontsource/instrument-sans/700.css'

// Вигляд тексту з редактора (клас rich-text)
import '@scss/rich-text.scss'

import router from "./router/router";

import App from './App.vue'

const pinia = createPinia()
const app = createApp(App)

app.use(pinia)
app.use(router)

app.mount('#app')
