<script setup lang="ts">
import type { BreadcrumbItem } from '@/types'
import { Head } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Heading from '@/components/Heading.vue'
import TimeStamp from '@/components/TimeStamp.vue'
import AdministrationLayout from '@/layouts/administration/Layout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { index, show } from '@/routes/administration/repositories'

/*
 * A Repository's page in the Administration section. Its Repository ID and Prefix never
 * change, and its password is never sent to the browser.
 */
const props = defineProps<{
  repository: App.Data.Administration.AdministeredRepositoryData
}>()

const { t, locale } = useI18n()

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
              <TimeStamp :value="repository.created_at" />
              <template v-if="repository.added_by_name">
                {{ t('administration.repositories.added-by', { name: repository.added_by_name }) }}
              </template>
            </dd>
          </div>
        </dl>
      </div>
    </AdministrationLayout>
  </AppLayout>
</template>
