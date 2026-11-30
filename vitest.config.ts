import { fileURLToPath, URL } from 'node:url';
import react from '@vitejs/plugin-react';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js/site', import.meta.url)),
        },
    },
    plugins: [react()],
    test: {
        environment: 'jsdom',
        globals: true,
        css: false,
        setupFiles: ['resources/js/site/test/setup.ts'],
        include: ['resources/js/**/*.test.{ts,tsx}'],
    },
});
