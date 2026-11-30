import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js/site', import.meta.url)),
        },
    },
    plugins: [
        laravel({
            // Entry situs: bundle keluar sebagai site-*.js dan site-*.css
            // (kunci manifest mengikuti path input, perilaku laravel-vite-plugin).
            // Entry kedua: lapisan tema panel admin (CSS saja, dimuat setelah
            // CSS bawaan Filament lewat PanelsRenderHook::STYLES_AFTER).
            input: [
                'resources/js/site/main.tsx',
                'resources/css/filament/admin/theme.css',
            ],
            refresh: true,
        }),
        react(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
