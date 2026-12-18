<script setup lang="ts">
import type { DataTableColumn } from '@/lib/dataTable'
import { computed, h } from 'vue'
import { useI18n } from 'vue-i18n'
import DataTable from '@/components/DataTable.vue'
import TimeStamp from '@/components/TimeStamp.vue'
import { dataTableColumnHelper } from '@/lib/dataTable'

type AccountChange = App.Data.Administration.AccountChangeData

/*
 * The changes made to a User's account, from the `account` activity log, with who made
 * each one (AU-10). A change with no causer was made on the server.
 */
defineProps<{
  accountChanges: AccountChange[]
}>()

const { t } = useI18n()
const column = dataTableColumnHelper<AccountChange>()

const columns = computed<DataTableColumn<AccountChange, any>[]>(() => [
  column.accessor('event', {
    header: () => t('administration.user.change'),
    cell: ({ getValue }) => h('span', { class: 'font-medium' }, t(`account-events.${getValue()}`)),
  }),
  column.accessor('causer_name', {
    header: () => t('administration.user.changed-by'),
    cell: ({ getValue }) => getValue() ?? t('administration.user.server'),
  }),
  column.accessor('created_at', {
    header: () => t('settings.account-security.when'),
    cell: ({ getValue }) => h(TimeStamp, {
      value: getValue(),
    }),
  }),
])
</script>

<template>
  <DataTable
    :columns="columns"
    :data="accountChanges"
    :caption="t('administration.user.changes-title')"
    data-test="account-changes"
  >
    <template #empty>
      {{ t('administration.user.changes-empty') }}
    </template>
  </DataTable>
</template>
