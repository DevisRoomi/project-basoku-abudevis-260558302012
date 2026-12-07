import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin-charts.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600, 700, 800, 900],
                    optimizedFallbacks: false,
                }),
                bunny('Playfair Display', {
                    weights: [400, 500, 600, 700, 800, 900],
                    styles: ['normal', 'italic'],
                    preload: [
                        { weight: 700, style: 'normal' },
                        { weight: 400, style: 'italic' },
                    ],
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
