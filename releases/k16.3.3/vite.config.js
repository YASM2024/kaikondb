import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { inputs, distribution } from './build-assets.js';
import { basename } from 'node:path';

export default defineConfig({
    envDir: '../../share',
    base: process.env.NODE_ENV === 'production' ? './' : undefined,
    build: { outDir: 'public/build', emptyOutDir: true, assetsInlineLimit: 0 },
    plugins: [
        laravel({
            publicDirectory: '../../share/public',
            buildDirectory: 'build/' + basename(process.cwd()),
            input: inputs,
            refresh: true,
        }),
        distribution(),
    ],
});
