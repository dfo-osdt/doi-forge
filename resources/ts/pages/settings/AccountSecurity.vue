<script setup lang="ts">
import type { BreadcrumbItem } from '@/types'
import { Head } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Heading from '@/components/Heading.vue'
import RepositoryRolesTable from '@/components/RepositoryRolesTable.vue'
import SignInHistoryTable from '@/components/SignInHistoryTable.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import SettingsLayout from '@/layouts/settings/Layout.vue'
import { show } from '@/routes/account-security'

defineProps<{
  signIns: Spatie.LaravelData.PaginatedDataCollection<number, App.Data.Auth.SignInEventData>
  access: App.Data.Auth.AccountAccessData
  repositoryRoles: App.Data.Auth.RepositoryRolesData[]
}>()

const { t } = useI18n()

const breadcrumbItems = computed<BreadcrumbItem[]>(() => [
  {
    title: t('settings.account-security.head'),
    href: show(),
  },
])
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head :title="t('settings.account-security.head')" />

    <h1 class="sr-only">
      {{ t('settings.account-security.head') }}
    </h1>

    <SettingsLayout wide>
      <div class="flex flex-col gap-6">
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

      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('repository-roles.title')"
          :description="t('settings.account-security.roles-description')"
        />

        <RepositoryRolesTable :repository-roles="repositoryRoles" />
      </div>

      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('settings.account-security.history-title')"
          :description="t('settings.account-security.history-description')"
        />

        <SignInHistoryTable :sign-ins="signIns" />
      </div>
    </SettingsLayout>
  </AppLayout>
</template>
