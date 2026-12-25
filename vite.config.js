import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/admin.css', 'resources/css/website.css', 'resources/js/app.js', 'resources/js/certificate-editor.js'],
            refresh: true,
        }),
    ],
});
