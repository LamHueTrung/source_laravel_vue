import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import vuetify from 'vite-plugin-vuetify';
import path from 'path';

export default defineConfig({
    plugins: [
        laravel({
            input: ['src/admin/main.js'],
            refresh: true,
        }),
        vue(),
        vuetify({ autoImport: true }),
    ],
    resolve: {
        alias: [
            { find: '@locales', replacement: path.resolve(import.meta.dirname, 'src/locales') },
            { find: '@shared', replacement: path.resolve(import.meta.dirname, 'src/shared') },
            { find: '@', replacement: path.resolve(import.meta.dirname, 'src/admin') },
        ],
    },
    build: {
        chunkSizeWarningLimit: 1200,
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        if (id.includes('ol')) return 'vendor-gis';
                        if (id.includes('echarts') || id.includes('zrender')) return 'vendor-charts';
                        if (id.includes('vuetify')) return 'vendor-vuetify';
                        if (id.includes('vue') || id.includes('pinia')) return 'vendor-vue';
                    }
                },
            },
        },
    },
    server: {
        host: '0.0.0.0',
        cors: true,
        hmr: {
            host: process.env.VITE_HMR_HOST || '192.168.48.219',
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
