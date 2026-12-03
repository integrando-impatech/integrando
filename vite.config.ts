import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    // Relative addresses let one build work at the live address and in the folder of staging.
    base: './',
    plugins: [laravel({ input: 'resources/js/app.tsx', refresh: true }), react(), tailwindcss()],
});
