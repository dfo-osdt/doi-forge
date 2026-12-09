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
      '@': resolve(import.meta.dirname, 'resources/ts'),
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
          optimizedFallbacks: false,
        }),
        fontsource('DM Serif Display', {
          weights: [400],
          optimizedFallbacks: false,
        }),
        fontsource('IBM Plex Mono', {
          weights: [400, 500],
          optimizedFallbacks: false,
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
        resolve(import.meta.dirname, 'resources/ts/locales/**'),
      ],
    }),
  ],
})
