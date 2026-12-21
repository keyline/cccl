import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/look2.css', 'resources/js/look2/index.js', 'resources/css/look3.css', 'resources/js/look3.js'],
            refresh: true,
            fonts: [
                bunny('Atkinson Hyperlegible', { weights: [400, 700] }),
                bunny('Playfair Display', { weights: [700] }),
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
