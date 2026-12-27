import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue'
import { fileURLToPath, URL } from 'node:url';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        vue(),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
            '@scss': fileURLToPath(new URL('./resources/scss', import.meta.url)),
        },
    },
    build: {
        rolldownOptions: {
            treeshake: {
                // Модуль .vue лише оголошує компонент, тож невикористаний реекспорт з barrel (index.ts) можна
                // відкинути разом з його залежностями: інакше сторінка, що бере з barrel один BaseSection, тягнула
                // Google Maps, Datepicker і Pagination. Стилі SFC (id з ?vue&type=style) під правило не потрапляють.
                // Те саме з composables: каркас бере з barrel useRequest і тягнув DOMPurify та ElNotification. Їхній код
                // рівня модуля (registerPlugin, addHook) потрібен лише разом з експортом, тож не губиться
                moduleSideEffects: [
                    {test: /\.vue$/, sideEffects: false},
                    {test: /\/modules\/app\/composables\//, sideEffects: false},
                ],
            },
        },
    },
    css: {
        preprocessorOptions: {
            scss: {
                additionalData: `@use "@scss/variables" as *;`
            },
        },
    },
});
