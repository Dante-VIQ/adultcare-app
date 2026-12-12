import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    server: {
        host: '127.0.0.1',
        port: 5173,
        strictPort: true,
    },
    plugins: [
        laravel({
            // One stylesheet per colour palette (formerly one inline Tailwind CDN config per layout)
            input: [
                'resources/css/app.css',      // purple palette: public site layout + admin
                'resources/css/classic.css',  // gold/navy palette: booking, auth, jobs
                'resources/css/qr.css',
                'resources/css/analytic.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
    ],
});
