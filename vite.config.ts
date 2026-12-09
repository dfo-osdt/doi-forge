import { resolve } from 'node:path'
import VueI18nPlugin from '@intlify/unplugin-vue-i18n/vite'
import { wayfinder } from '@laravel/vite-plugin-wayfinder'
import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import laravel from 'laravel-vite-plugin'
import { fontsource } from 'laravel-vite-plugin/fonts'
import { defineConfig } from 'vite'
import VueDevTools from 'vite-plugin-vue-devtools'

export default defineConfig({
  resolve: {
    alias: {
      '@': resolve(__dirname, 'resources/ts'),
    },
  },
  plugins: [
    VueDevTools({
      appendTo: 'resources/ts/app.ts',
    }),
    laravel({
      input: ['resources/ts/app.ts'],
      refresh: true,
      fonts: [
        fontsource('Instrument Sans', {
          weights: [400, 500, 600],
        }),
        fontsource('DM Serif Display', {
          weights: [400],
        }),
        fontsource('IBM Plex Mono', {
          weights: [400, 500],
        }),
      ],
    }),
    tailwindcss(),
    vue({
      template: {
        transformAssetUrls: {
          base: null,
          includeAbsolute: false,
        },
      },
    }),
    wayfinder({
      path: 'resources/ts',
      command: 'php artisan wayfinder:generate --path=resources/ts',
      formVariants: true,
    }),
    VueI18nPlugin({
      runtimeOnly: true,
      compositionOnly: true,
      include: [
        resolve(__dirname, 'resources/ts/locales/**'),
      ],
    }),
  ],
})
