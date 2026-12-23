<script setup lang="ts">
import type { BreadcrumbItem } from '@/types'
import { Head, Link } from '@inertiajs/vue3'
import { Pencil } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Heading from '@/components/Heading.vue'
import TextLink from '@/components/TextLink.vue'
import TimeStampBy from '@/components/TimeStampBy.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import AdministrationLayout from '@/layouts/administration/Layout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { edit, index, show } from '@/routes/administration/repositories'
import { show as showUser } from '@/routes/administration/users'

/*
 * A Repository's page in the Administration section. Its Repository ID and Prefix never
 * change, and its password is never sent to the browser. Its Editors and Approvers are
 * listed read-only: their Roles are changed on their User pages.
 */
const props = defineProps<{
  repository: App.Data.Administration.AdministeredRepositoryData
  editors: App.Data.Administration.RoleHolderData[]
  approvers: App.Data.Administration.RoleHolderData[]
}>()

const { t, locale } = useI18n()

const roleHolders = computed(() => [
  { key: 'editors', users: props.editors },
  { key: 'approvers', users: props.approvers },
])

const name = computed(() => locale.value === 'fr'
  ? props.repository.name_fr
  : props.repository.name_en)

const breadcrumbItems = computed<BreadcrumbItem[]>(() => [
  {
    title: t('administration.repositories.head'),
    href: index(),
  },
  {
    title: props.repository.datacite_repository_id,
    href: show(props.repository.datacite_repository_id),
  },
])
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head :title="name" />

    <h1 class="sr-only">
      {{ name }}
    </h1>

    <AdministrationLayout>
      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="name"
          :description="repository.datacite_repository_id"
        />

        <dl class="grid gap-4 text-sm sm:grid-cols-2" data-test="repository-details">
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.repositories.name-en') }}
            </dt>
            <dd class="text-muted-foreground">
              {{ repository.name_en }}
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.repositories.name-fr') }}
            </dt>
            <dd class="text-muted-foreground" lang="fr">
              {{ repository.name_fr }}
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.repositories.repository-id') }}
            </dt>
            <dd class="font-mono text-xs text-muted-foreground">
              {{ repository.datacite_repository_id }}
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.repositories.prefix') }}
            </dt>
            <dd class="font-mono text-xs text-muted-foreground">
              {{ repository.datacite_prefix }}
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.repositories.status') }}
            </dt>
            <dd class="text-muted-foreground">
              {{ repository.active ? t('administration.repositories.active') : t('administration.repositories.inactive') }}
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.repositories.added') }}
            </dt>
            <dd class="text-muted-foreground">
              <TimeStampBy :value="repository.created_at" :name="repository.added_by_name" />
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('administration.repositories.password-set') }}
            </dt>
            <dd class="text-muted-foreground" data-test="password-set">
              <TimeStampBy :value="repository.password_set_at" :name="repository.password_set_by_name" />
            </dd>
          </div>
        </dl>

        <div>
          <Button as-child variant="secondary" data-test="edit-repository">
            <Link :href="edit(repository.datacite_repository_id)">
              <Pencil class="size-4" aria-hidden="true" />
              {{ t('administration.repositories.edit') }}
            </Link>
          </Button>
        </div>
      </div>

      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('administration.repositories.role-holders-title')"
          :description="t('administration.repositories.role-holders-description')"
        />

        <dl class="grid gap-4 text-sm sm:grid-cols-2">
          <div v-for="group in roleHolders" :key="group.key" class="grid content-start gap-1" :data-test="group.key">
            <dt class="font-medium">
              {{ t(`administration.repositories.${group.key}`) }}
            </dt>
            <dd class="text-muted-foreground">
              <ul v-if="group.users.length" class="grid gap-1">
                <li v-for="user in group.users" :key="user.id" class="flex flex-wrap items-center gap-2">
                  <TextLink :href="showUser(user.id)">
                    {{ user.name }}
                  </TextLink>
                  <Badge v-if="!user.active" variant="outline">
                    {{ t('administration.users.deactivated') }}
                  </Badge>
                </li>
              </ul>
              <template v-else>
                {{ t(`administration.repositories.no-${group.key}`) }}
              </template>
            </dd>
          </div>
        </dl>
      </div>
    </AdministrationLayout>
  </AppLayout>
</template>
