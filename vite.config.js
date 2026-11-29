import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            // Entry situs: bundle keluar sebagai site-*.js dan site-*.css
            // (kunci manifest mengikuti path input, perilaku laravel-vite-plugin).
            input: ['resources/js/site/main.tsx'],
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
