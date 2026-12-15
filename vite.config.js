import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { local } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

/**
 * Fonts are self-hosted WOFF2 files (Latin subset) from resources/fonts. One @font-face per weight
 * keeps browsers from downloading a WOFF copy next to each WOFF2, and only the two weights the
 * first screen paints with are preloaded so they don't compete with the stylesheet.
 */
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                local('Bricolage Grotesque', {
                    variants: [
                        { src: 'resources/fonts/bricolage-grotesque-500.woff2', weight: 500 },
                        { src: 'resources/fonts/bricolage-grotesque-700.woff2', weight: 700 },
                        { src: 'resources/fonts/bricolage-grotesque-800.woff2', weight: 800 },
                    ],
                    preload: [{ weight: 800 }],
                    optimizedFallbacks: false,
                }),
                local('Inter', {
                    variants: [
                        { src: 'resources/fonts/inter-400.woff2', weight: 400 },
                        { src: 'resources/fonts/inter-500.woff2', weight: 500 },
                        { src: 'resources/fonts/inter-600.woff2', weight: 600 },
                        { src: 'resources/fonts/inter-700.woff2', weight: 700 },
                    ],
                    preload: [{ weight: 400 }],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
