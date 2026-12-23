<script setup lang="ts">
import type { DataTableColumn } from '@/lib/dataTable'
import { computed, h } from 'vue'
import { useI18n } from 'vue-i18n'
import DataTable from '@/components/DataTable.vue'
import { Badge } from '@/components/ui/badge'
import { dataTableColumnHelper } from '@/lib/dataTable'

type RepositoryRoles = App.Data.Auth.RepositoryRolesData

/*
 * The Roles a User holds on every Repository, read-only, with inactive Repositories
 * marked.
 */
defineProps<{
  repositoryRoles: RepositoryRoles[]
}>()

const { t, locale } = useI18n()
const column = dataTableColumnHelper<RepositoryRoles>()

const columns = computed<DataTableColumn<RepositoryRoles, any>[]>(() => [
  column.accessor(row => locale.value === 'fr'
    ? row.name_fr
    : row.name_en, {
    id: 'name',
    header: () => t('repository-roles.repository'),
    cell: ({ row, getValue }) => h('div', { class: 'flex flex-col gap-1' }, [
      h('div', { class: 'flex flex-wrap items-center gap-2' }, [
        h('span', { class: 'font-medium' }, getValue()),
        row.original.active
          ? null
          : h(Badge, { variant: 'outline' }, () => t('repository-roles.inactive')),
      ]),
      h('span', { class: 'font-mono text-xs text-muted-foreground' }, row.original.datacite_repository_id),
    ]),
  }),
  column.accessor('roles', {
    header: () => t('repository-roles.roles'),
    cell: ({ row }) => row.original.roles.length
      ? h('div', { class: 'flex flex-wrap gap-1' }, row.original.roles.map(role =>
          h(Badge, { key: role, variant: 'secondary' }, () => t(`repository-roles.names.${role}`))))
      : h('span', { class: 'text-muted-foreground' }, t('repository-roles.none')),
  }),
])
</script>

<template>
  <DataTable
    :columns="columns"
    :data="repositoryRoles"
    :caption="t('repository-roles.title')"
    data-test="repository-roles"
  >
    <template #empty>
      {{ t('repository-roles.empty') }}
    </template>
  </DataTable>
</template>
