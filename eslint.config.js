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
    rules: {
      // The browser's own required check speaks the browser's language, not the page's,
      // so a French page in an English browser says "Please fill out this field." The
      // server checks required fields and answers in the person's language.
      'vue/no-restricted-syntax': [
        'error',
        {
          selector: 'VAttribute[directive=false][key.name=\'required\']',
          message: 'Use aria-required="true" and let the server check the field: the browser\'s required message ignores the page\'s language.',
        },
        {
          selector: 'VAttribute[directive=true][key.name.name=\'bind\'][key.argument.name=\'required\']',
          message: 'Use aria-required="true" and let the server check the field: the browser\'s required message ignores the page\'s language.',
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
