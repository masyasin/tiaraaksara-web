import react from '@vitejs/plugin-react';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    plugins: [react()],
    test: {
        environment: 'jsdom',
        globals: true,
        css: false,
        setupFiles: ['resources/js/site/test/setup.ts'],
        include: ['resources/js/**/*.test.{ts,tsx}'],
    },
});
