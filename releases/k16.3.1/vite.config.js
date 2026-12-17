import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { inputs, distribution } from './build-assets.js';
import { basename, resolve } from 'node:path';

import { randomUUID } from 'node:crypto';

const stage = resolve('bootstrap/cache', 'assets-'+randomUUID());

export default defineConfig({
    envDir: '../../share',
    base: process.env.NODE_ENV === 'production' ? './' : undefined,
    build: { outDir: stage, emptyOutDir: false, assetsInlineLimit: 0 },
    plugins: [
        laravel({
            hotFile: resolve('bootstrap/cache/vite.hot'),
            publicDirectory: '../../share/public',
            buildDirectory: 'build/' + basename(process.cwd()),
            input: inputs,
            refresh: true,
        }),
        distribution(stage),
    ],
});
