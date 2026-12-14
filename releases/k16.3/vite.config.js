import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    envDir: '../../share',
    build: { emptyOutDir: false },
    plugins: [
        laravel({
            publicDirectory: '../../share/public',
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
});
