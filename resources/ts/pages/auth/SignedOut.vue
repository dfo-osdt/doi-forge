<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'
import { Button } from '@/components/ui/button'
import AuthBase from '@/layouts/AuthLayout.vue'
import { login } from '@/routes'

const { t } = useI18n()
</script>

<template>
  <AuthBase
    :title="t('auth.signed-out.title')"
    :description="t('auth.signed-out.description')"
  >
    <Head :title="t('auth.signed-out.head')" />

    <Button as-child class="w-full">
      <Link :href="login()">
        {{ t('auth.signed-out.sign-in-again') }}
      </Link>
    </Button>
  </AuthBase>
</template>
