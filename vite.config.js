import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import { VitePWA } from 'vite-plugin-pwa'
import path from 'path'

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
        }),

        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),

        VitePWA({
            outDir: 'public',
            buildBase: '/',
            base: '/',
            scope: '/',
            registerType: 'autoUpdate',
            injectRegister: 'script',

            manifest: {
                name: 'SteamCup',
                short_name: 'SteamCup',
                description: 'Sistema de gestión de pedidos de SteamCup',
                theme_color: '#09090b',
                background_color: '#09090b',
                display: 'standalone',
                start_url: '/',
                scope: '/',

                icons: [
                    {
                        src: '/icons/image.png',
                        sizes: '192x192',
                        type: 'image/png',
                    },
                    {
                        src: '/icons/image.png',
                        sizes: '512x512',
                        type: 'image/png',
                    },
                ],
            },

            workbox: {
                globDirectory: 'public',
                globPatterns: [
                    'build/**/*.{js,css}',
                ],
                navigateFallback: null,
                cleanupOutdatedCaches: true,
            },
        }),
    ],

    resolve: {
        alias: {
            '@': path.resolve(__dirname, 'resources/js'),
        },
    },
})