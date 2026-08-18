import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            // resources/css/auth.css: Tailwind, solo para las vistas de
            // login/register (layouts/guest.blade.php). Ver ese archivo
            // para el porqué de mantenerlo separado de app.css.
            input: ['resources/css/app.css', 'resources/css/auth.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            usePolling: true,
        }
    }
});
