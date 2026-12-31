import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

// Only Lando sets this. Vite then listens on every interface, but gives the browser an address it can open.
const devServerOrigin = process.env.VITE_DEV_SERVER_ORIGIN;

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
        }),
        vue({
            template: { transformAssetUrls: { base: null, includeAbsolute: false } },
        }),
        tailwindcss(),
    ],
    resolve: {
        alias: { '@': '/resources/js' },
    },
    server: {
        ...(devServerOrigin && {
            host: '0.0.0.0',
            port: Number(new URL(devServerOrigin).port),
            strictPort: true,
            origin: devServerOrigin,
            cors: { origin: process.env.APP_URL },
            hmr: { host: new URL(devServerOrigin).hostname },
        }),
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
