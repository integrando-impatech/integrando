import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

export default defineConfig({
    root: 'preview',
    publicDir: '../public',
    plugins: [react(), tailwindcss()],
    server: { port: 5174, open: true },
});
