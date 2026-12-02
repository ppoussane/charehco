import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/passkeys.js',
                'resources/css/site.css',
                'resources/js/site.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
                // The CHAREHARCH wordmark only.
                bunny('Taviraj', {
                    weights: [300, 400],
                }),
                // Headings, in English and Farsi.
                bunny('Markazi Text', {
                    weights: [400, 500, 600, 700],
                    subsets: ['arabic', 'latin'],
                }),
                bunny('Hanken Grotesk', {
                    weights: [300, 400, 500, 600],
                }),
                // Persian (FA) pages.
                bunny('Vazirmatn', {
                    weights: [300, 400, 500, 600],
                    subsets: ['arabic', 'latin'],
                }),
            ],
        }),
        tailwindcss(),
    ]),
    server: {
        cors: true,
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/storage/framework/views/**',
                '**/vendor/**',
            ],
        },
    },
});
