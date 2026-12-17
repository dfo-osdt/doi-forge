<script setup lang="ts">
import type { BreadcrumbItem } from '@/types'
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Heading from '@/components/Heading.vue'
import { Button } from '@/components/ui/button'
import { useFormatDateTime } from '@/composables/useFormatDateTime'
import AppLayout from '@/layouts/AppLayout.vue'
import SettingsLayout from '@/layouts/settings/Layout.vue'
import { show } from '@/routes/account-security'

defineProps<{
  signIns: Spatie.LaravelData.PaginatedDataCollection<number, App.Data.Auth.SignInEventData>
  access: App.Data.Auth.AccountAccessData
}>()

const { t } = useI18n()
const formatDateTime = useFormatDateTime()

const breadcrumbItems = computed<BreadcrumbItem[]>(() => [
  {
    title: t('settings.account-security.head'),
    href: show(),
  },
])

function eventLabel(signIn: App.Data.Auth.SignInEventData): string {
  return signIn.event === 'refusal'
    ? t(`settings.account-security.events.${signIn.outcome}`)
    : t(`settings.account-security.events.${signIn.event}`)
}
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head :title="t('settings.account-security.head')" />

    <h1 class="sr-only">
      {{ t('settings.account-security.head') }}
    </h1>

    <SettingsLayout>
      <div class="flex flex-col space-y-6">
        <Heading
          variant="small"
          :title="t('settings.account-security.access-title')"
          :description="t('settings.account-security.access-description')"
        />

        <p class="text-sm" data-test="current-access">
          {{ access.is_administrator
            ? t('settings.account-security.administrator')
            : t('settings.account-security.not-administrator') }}
        </p>
      </div>

      <div class="flex flex-col space-y-6">
        <Heading
          variant="small"
          :title="t('settings.account-security.history-title')"
          :description="t('settings.account-security.history-description')"
        />

        <p v-if="signIns.data.length === 0" class="text-sm text-muted-foreground">
          {{ t('settings.account-security.history-empty') }}
        </p>

        <ol v-else class="divide-y rounded-md border text-sm" data-test="sign-in-history">
          <li
            v-for="(signIn, index) in signIns.data"
            :key="`${signIn.created_at}-${index}`"
            class="grid gap-1 p-3"
          >
            <div class="flex flex-wrap items-baseline justify-between gap-x-4">
              <span class="font-medium">{{ eventLabel(signIn) }}</span>
              <time :datetime="signIn.created_at" class="text-muted-foreground">
                {{ formatDateTime(signIn.created_at) }}
              </time>
            </div>
            <dl class="grid grid-cols-[auto_1fr] gap-x-3 text-muted-foreground">
              <dt>{{ t('settings.account-security.ip-address') }}</dt>
              <dd>{{ signIn.ip_address ?? t('settings.account-security.unknown') }}</dd>
              <dt>{{ t('settings.account-security.browser') }}</dt>
              <dd class="break-all">
                {{ signIn.user_agent ?? t('settings.account-security.unknown') }}
              </dd>
            </dl>
          </li>
        </ol>

        <nav
          v-if="signIns.meta.prev_page_url || signIns.meta.next_page_url"
          class="flex justify-between"
          :aria-label="t('settings.account-security.pages')"
        >
          <Button v-if="signIns.meta.prev_page_url" variant="outline" as-child>
            <Link :href="signIns.meta.prev_page_url" preserve-scroll>
              {{ t('settings.account-security.previous') }}
            </Link>
          </Button>
          <span v-else />
          <Button v-if="signIns.meta.next_page_url" variant="outline" as-child>
            <Link :href="signIns.meta.next_page_url" preserve-scroll>
              {{ t('settings.account-security.next') }}
            </Link>
          </Button>
        </nav>
      </div>
    </SettingsLayout>
  </AppLayout>
</template>
