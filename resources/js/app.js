import './bootstrap';
import { createApp } from 'vue'
import { createPinia } from 'pinia'
// Компоненти Element Plus імпортуються в місцях використання разом зі своїми стилями. Стилі кнопки — глобально:
// шаблони ставлять класи el-button на звичайні <button>/<a>.
import 'element-plus/es/components/button/style/css'

import router from "./router/router";

import App from './App.vue'

const pinia = createPinia()
const app = createApp(App)

app.use(pinia)
app.use(router)

app.mount('#app')
