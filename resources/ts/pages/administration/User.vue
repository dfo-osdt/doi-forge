<script setup lang="ts">
import type { BreadcrumbItem } from '@/types'
import { Form, Head } from '@inertiajs/vue3'
import { Info } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import AdministratorController from '@/actions/App/Http/Controllers/Administration/AdministratorController'
import DeactivationController from '@/actions/App/Http/Controllers/Administration/DeactivationController'
import AccountChangesTable from '@/components/AccountChangesTable.vue'
import Heading from '@/components/Heading.vue'
import RepositoryRolesForm from '@/components/RepositoryRolesForm.vue'
import SignInHistoryTable from '@/components/SignInHistoryTable.vue'
import TimeStamp from '@/components/TimeStamp.vue'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import AdministrationLayout from '@/layouts/administration/Layout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { index, show } from '@/routes/administration/users'

/*
 * A User's page in the Administration section: their directory details, their access,
 * the form for their Roles on each Repository, the account actions the Administrator can take, their
 * sign-in history with refusal reasons, and the changes made to their account. The
 * server checks each action again (UserPolicy).
 */
const props = defineProps<{
  user: App.Data.Administration.AdministeredUserData
  actions: App.Data.Administration.AccountActionsData
  isOwnAccount: boolean
  repositoryRoles: App.Data.Auth.RepositoryRolesData[]
  signIns: Spatie.LaravelData.PaginatedDataCollection<number, App.Data.Auth.SignInEventData>
  accountChanges: App.Data.Administration.AccountChangeData[]
}>()

const { t } = useI18n()

const breadcrumbItems = computed<BreadcrumbItem[]>(() => [
  {
    title: t('administration.users.head'),
    href: index(),
  },
  {
    title: props.user.name,
    href: show(props.user.id),
  },
])

const accountActions = computed(() => [
  {
    key: 'grant-administrator',
    isAvailable: props.actions.grant_administrator,
    form: AdministratorController.store.form(props.user.id),
    variant: 'default' as const,
  },
  {
    key: 'remove-administrator',
    isAvailable: props.actions.remove_administrator,
    form: AdministratorController.destroy.form(props.user.id),
    variant: 'outline' as const,
  },
  {
    key: 'reactivate',
    isAvailable: props.actions.reactivate,
    form: DeactivationController.destroy.form(props.user.id),
    variant: 'default' as const,
  },
  {
    key: 'deactivate',
    isAvailable: props.actions.deactivate,
    form: DeactivationController.store.form(props.user.id),
    variant: 'destructive' as const,
  },
].filter(action => action.isAvailable))
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head :title="user.name" />

    <h1 class="sr-only">
      {{ user.name }}
    </h1>

    <AdministrationLayout>
      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="user.name"
          :description="user.email"
        />

        <div class="flex flex-col gap-2">
          <h3 class="text-sm font-medium">
            {{ t('administration.user.details-title') }}
          </h3>
          <p class="text-sm text-muted-foreground">
            {{ t('administration.user.details-description') }}
          </p>
        </div>

        <dl class="grid gap-4 text-sm sm:grid-cols-2" data-test="user-details">
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.user.identity-provider') }}
            </dt>
            <dd class="text-muted-foreground">
              {{ t(`administration.user.providers.${user.auth_provider}`) }}
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.user.provider-id') }}
            </dt>
            <dd class="font-mono text-xs break-all text-muted-foreground">
              {{ user.auth_provider_id }}
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.user.language') }}
            </dt>
            <dd class="text-muted-foreground">
              {{ t(`administration.user.languages.${user.locale}`) }}
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.user.last-signed-in') }}
            </dt>
            <dd class="text-muted-foreground">
              <TimeStamp v-if="user.last_signed_in_at" :value="user.last_signed_in_at" />
              <template v-else>
                {{ t('administration.user.never-signed-in') }}
              </template>
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.user.added') }}
            </dt>
            <dd class="text-muted-foreground">
              <TimeStamp :value="user.created_at" />
            </dd>
          </div>
        </dl>
      </div>

      <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2">
          <h3 class="text-sm font-medium">
            {{ t('administration.user.access-title') }}
          </h3>
          <p class="text-sm text-muted-foreground">
            {{ t('administration.user.access-description') }}
          </p>
        </div>

        <dl class="grid gap-4 text-sm" data-test="user-access">
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.user.administrator') }}
            </dt>
            <dd class="text-muted-foreground">
              {{ user.is_administrator ? t('administration.user.yes') : t('administration.user.no') }}
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.user.status') }}
            </dt>
            <dd class="text-muted-foreground">
              {{ user.active ? t('administration.user.active') : t('administration.user.deactivated') }}
            </dd>
          </div>
        </dl>
      </div>

      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('repository-roles.title')"
          :description="t('administration.user.roles-description')"
        />

        <Alert v-if="!user.last_signed_in_at" role="note" data-test="entra-assignment">
          <Info class="size-4" aria-hidden="true" />
          <AlertDescription>
            <p>{{ t('administration.user.entra-assignment') }}</p>
          </AlertDescription>
        </Alert>

        <RepositoryRolesForm :user-id="user.id" :repository-roles="repositoryRoles" />
      </div>

      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('administration.user.actions-title')"
          :description="t('administration.user.actions-description')"
        />

        <p v-if="isOwnAccount" class="text-sm" data-test="own-account">
          {{ t('administration.user.own-account') }}
        </p>

        <div v-if="accountActions.length" class="flex flex-wrap gap-3">
          <Form
            v-for="action in accountActions"
            :key="action.key"
            v-slot="{ processing }"
            v-bind="action.form"
            :options="{ preserveScroll: true }"
          >
            <Button
              type="submit"
              :variant="action.variant"
              :disabled="processing"
              :data-test="action.key"
            >
              {{ t(`administration.user.${action.key}`) }}
            </Button>
          </Form>
        </div>
        <p v-else-if="!isOwnAccount" class="text-sm text-muted-foreground">
          {{ t('administration.user.no-actions') }}
        </p>
      </div>

      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('administration.user.sign-ins-title')"
          :description="t('administration.user.sign-ins-description')"
        />

        <SignInHistoryTable :sign-ins="signIns" show-reason />
      </div>

      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('administration.user.changes-title')"
          :description="t('administration.user.changes-description')"
        />

        <AccountChangesTable :account-changes="accountChanges" />
      </div>
    </AdministrationLayout>
  </AppLayout>
</template>
