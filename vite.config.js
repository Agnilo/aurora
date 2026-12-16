import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    server: {
        host: '127.0.0.1',
        port: 5300,
        strictPort: true,
    },
    plugins: [
        laravel({
            input: [
                'resources/css/vendor/fonts.css',
                'resources/css/vendor/bootstrap.css',
                'resources/css/frontend/app.css',
                'resources/js/app.js',
                'resources/css/admin/app.css',
                'resources/js/admin.js',
                'resources/css/frontend/auth.css',
                'resources/js/auth.js',
                'resources/js/onboarding.js',
                'resources/css/frontend/welcome.css',
                'resources/js/aurora-system-toasts.js',
                'resources/js/language-switch.js',
            ],
            refresh: true,
        }),
    ],
});
