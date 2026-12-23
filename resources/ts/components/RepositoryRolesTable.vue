<script setup lang="ts">
import type { DataTableColumn } from '@/lib/dataTable'
import { computed, h } from 'vue'
import { useI18n } from 'vue-i18n'
import DataTable from '@/components/DataTable.vue'
import RepositoryLabel from '@/components/RepositoryLabel.vue'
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
    cell: ({ row, getValue }) => h(RepositoryLabel, {
      name: getValue(),
      dataciteRepositoryId: row.original.datacite_repository_id,
      active: row.original.active,
    }),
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
