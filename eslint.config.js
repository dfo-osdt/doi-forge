import antfu from '@antfu/eslint-config'
import vueAccessibility from 'eslint-plugin-vuejs-accessibility'

export default antfu(
  {
    formatters: true,
    vue: true,
    ignores: [
      '*.md',
      'docs/**',
      'storage/**',
      'resources/ts/actions/**',
      'resources/ts/routes/**',
      'resources/ts/wayfinder/**',
    ],
    rules: {
      'markdown/no-multiple-h1': 'off',
      // Autofix adds `trustPolicy: no-downgrade`, which makes pnpm reject the
      // committed lockfile and breaks every `pnpm run` until it is rebuilt.
      'pnpm/yaml-enforce-settings': 'off',
    },
  },
  // WCAG 2.2 AA and WAI-ARIA in Vue templates (docs/design.md §3.3).
  ...vueAccessibility.configs['flat/recommended'],
  {
    rules: {
      // A label is associated by `for`/`id` or by nesting its control; WCAG accepts either.
      'vuejs-accessibility/label-has-for': [
        'error',
        {
          required: {
            some: ['nesting', 'id'],
          },
        },
      ],
    },
  },
  {
    // The shadcn-vue Label wrapper receives `for` from whoever uses it.
    files: ['resources/ts/components/ui/label/Label.vue'],
    rules: {
      'vuejs-accessibility/label-has-for': 'off',
    },
  },
)
