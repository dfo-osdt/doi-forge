<script setup lang="ts">
import type { DataTableColumn } from '@/lib/dataTable'
import { computed, h } from 'vue'
import { useI18n } from 'vue-i18n'
import DataTable from '@/components/DataTable.vue'
import RoleBadge from '@/components/RoleBadge.vue'
import TextLink from '@/components/TextLink.vue'
import { Badge } from '@/components/ui/badge'
import { dataTableColumnHelper } from '@/lib/dataTable'
import { show } from '@/routes/administration/users'

type RoleHolder = App.Data.Administration.RoleHolderData

/*
 * A Repository's Approvers and Editors, read-only, each linked to the User page where
 * their Roles are changed. Deactivated Users are marked.
 */
defineProps<{
  roleHolders: RoleHolder[]
}>()

const { t } = useI18n()
const column = dataTableColumnHelper<RoleHolder>()

const columns = computed<DataTableColumn<RoleHolder, any>[]>(() => [
  column.accessor('name', {
    header: () => t('administration.users.name'),
    cell: ({ row, getValue }) => h('div', { class: 'flex flex-wrap items-center gap-2' }, [
      h(TextLink, {
        href: show(row.original.id),
      }, () => getValue()),
      row.original.active
        ? null
        : h(Badge, { variant: 'outline' }, () => t('administration.users.deactivated')),
    ]),
  }),
  column.accessor('roles', {
    header: () => t('repository-roles.roles'),
    cell: ({ row }) => h('div', { class: 'flex flex-wrap gap-1' }, row.original.roles.map(role => h(RoleBadge, { key: role, role }))),
  }),
])
</script>

<template>
  <DataTable
    :columns="columns"
    :data="roleHolders"
    :caption="t('administration.repositories.role-holders-title')"
    data-test="role-holders"
  >
    <template #empty>
      {{ t('administration.repositories.role-holders-empty') }}
    </template>
  </DataTable>
</template>
