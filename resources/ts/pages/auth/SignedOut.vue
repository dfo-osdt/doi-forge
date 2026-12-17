<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Button } from '@/components/ui/button'
import AuthBase from '@/layouts/AuthLayout.vue'
import { login } from '@/routes'

const { t } = useI18n()
const page = usePage()

/** After an idle sign-out the page says the session ended because of inactivity (AC-12). */
const description = computed(() => page.flash.idleSignOut
  ? t('auth.signed-out.idle-description')
  : t('auth.signed-out.description'))
</script>

<template>
  <AuthBase
    :title="t('auth.signed-out.title')"
    :description="description"
  >
    <Head :title="t('auth.signed-out.head')" />

    <Button as-child class="w-full">
      <Link :href="login()">
        {{ t('auth.signed-out.sign-in-again') }}
      </Link>
    </Button>
  </AuthBase>
</template>
