import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { resolve } from "path";


export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/nucleo/echo.js',
                'resources/js/libs/patternomaly.js',
            ],
            refresh: true,
        }),
    ],
    resolve: {
        alias: {
            '~fa': resolve(__dirname, 'node_modules/@fortawesome/fontawesome-free/scss'),
        }
    },
});
