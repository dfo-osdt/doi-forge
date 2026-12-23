<script setup lang="ts">
import type { DataTableColumn } from '@/lib/dataTable'
import type { BreadcrumbItem } from '@/types'
import { Head, Link } from '@inertiajs/vue3'
import { Plus } from '@lucide/vue'
import { computed, h } from 'vue'
import { useI18n } from 'vue-i18n'
import DataTable from '@/components/DataTable.vue'
import Heading from '@/components/Heading.vue'
import TextLink from '@/components/TextLink.vue'
import { Button } from '@/components/ui/button'
import AdministrationLayout from '@/layouts/administration/Layout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { dataTableColumnHelper } from '@/lib/dataTable'
import { create, index, show } from '@/routes/administration/repositories'

type RepositorySummary = App.Data.Administration.RepositorySummaryData

/*
 * The DataCite Repositories DOI Forge governs, which Administrators add from DataCite.
 */
defineProps<{
  repositories: RepositorySummary[]
}>()

const { t } = useI18n()
const column = dataTableColumnHelper<RepositorySummary>()

const breadcrumbItems = computed<BreadcrumbItem[]>(() => [
  {
    title: t('administration.repositories.head'),
    href: index(),
  },
])

const columns = computed<DataTableColumn<RepositorySummary, any>[]>(() => [
  column.accessor('datacite_repository_id', {
    header: () => t('administration.repositories.repository-id'),
    cell: ({ row, getValue }) => h(TextLink, {
      href: show(row.original.datacite_repository_id),
      class: 'font-mono text-xs',
    }, () => getValue()),
  }),
  column.accessor('name_en', {
    header: () => t('administration.repositories.name-en'),
  }),
  column.accessor('name_fr', {
    header: () => t('administration.repositories.name-fr'),
  }),
  column.accessor('datacite_prefix', {
    header: () => t('administration.repositories.prefix'),
    cell: ({ getValue }) => h('span', { class: 'font-mono text-xs' }, getValue()),
  }),
])
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head :title="t('administration.repositories.head')" />

    <h1 class="sr-only">
      {{ t('administration.repositories.head') }}
    </h1>

    <AdministrationLayout>
      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('administration.repositories.head')"
          :description="t('administration.repositories.description')"
        />

        <div class="flex justify-end">
          <Button as-child data-test="add-repository">
            <Link :href="create()">
              <Plus class="size-4" aria-hidden="true" />
              {{ t('administration.repositories.add') }}
            </Link>
          </Button>
        </div>

        <DataTable
          :columns="columns"
          :data="repositories"
          :caption="t('administration.repositories.head')"
          data-test="repositories"
        >
          <template #empty>
            {{ t('administration.repositories.empty') }}
          </template>
        </DataTable>
      </div>
    </AdministrationLayout>
  </AppLayout>
</template>
