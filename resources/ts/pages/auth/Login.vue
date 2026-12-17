<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import InputError from '@/components/InputError.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import AuthBase from '@/layouts/AuthLayout.vue'
import { redirect as entraRedirect } from '@/routes/entra'
import { signInAs } from '@/routes/local'

const { t } = useI18n()
const page = usePage()
const localSignInUsers = computed(() => page.props.localSignInUsers)
</script>

<template>
  <AuthBase
    :title="t('auth.login.title')"
    :description="t('auth.login.description')"
  >
    <Head :title="t('auth.login.head')" />

    <InputError class="text-center" :message="page.props.errors.user" />

    <Button as="a" :href="entraRedirect().url" size="lg" class="w-full" data-test="entra-sign-in">
      {{ t('auth.login.sign-in-with-microsoft') }}
    </Button>

    <section v-if="localSignInUsers" class="flex flex-col gap-3" data-test="local-sign-in">
      <h2 class="text-sm font-medium text-muted-foreground">
        {{ t('auth.login.sign-in-as') }}
      </h2>
      <ul class="flex flex-col gap-2">
        <li v-for="user in localSignInUsers" :key="user.id">
          <Link
            :href="signInAs(user.id)"
            as="button"
            :disabled="!user.active"
            class="flex w-full items-center justify-between gap-3 rounded-md border px-4 py-2 text-left text-sm transition-colors hover:bg-muted disabled:cursor-not-allowed disabled:opacity-50"
          >
            <span class="flex flex-col">
              <span class="font-medium">{{ user.name }}</span>
              <span class="text-muted-foreground">{{ user.email }}</span>
            </span>
            <Badge v-if="user.is_administrator" variant="secondary">
              {{ t('auth.administrator') }}
            </Badge>
            <Badge v-else-if="!user.active" variant="outline">
              {{ t('auth.deactivated') }}
            </Badge>
          </Link>
        </li>
      </ul>
    </section>
  </AuthBase>
</template>
