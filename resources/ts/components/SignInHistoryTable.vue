<script setup lang="ts">
import type { Component } from 'vue'
import type { DataTableColumn } from '@/lib/dataTable'
import { LogIn, LogOut, ShieldAlert } from '@lucide/vue'
import { computed, h } from 'vue'
import { useI18n } from 'vue-i18n'
import DataTable from '@/components/DataTable.vue'
import TimeStamp from '@/components/TimeStamp.vue'
import { dataTableColumnHelper } from '@/lib/dataTable'

type SignIn = App.Data.Auth.SignInEventData

/*
 * A User's sign-in history: what happened, when, from which browser and IP
 * address. The User's own history never shows refusal reasons, so a refusal never
 * reveals account details; only the
 * Administration section shows them, with `showReason`.
 */
const props = withDefaults(defineProps<{
  signIns: Spatie.LaravelData.PaginatedDataCollection<number, SignIn>
  /** Adds the refusal reason, for Administrators. */
  showReason?: boolean
}>(), {
  showReason: false,
})

const { t } = useI18n()
const column = dataTableColumnHelper<SignIn>()

/**
 * Primary for a sign-in, destructive for a refused or failed one, muted for a sign-out. The
 * label beside it carries the meaning; the icon is decoration.
 */
function eventIcon(signIn: SignIn): { icon: Component, class: string } {
  if (signIn.event === 'refusal') {
    return { icon: ShieldAlert, class: 'text-destructive' }
  }

  return signIn.event === 'sign_in'
    ? { icon: LogIn, class: 'text-primary' }
    : { icon: LogOut, class: 'text-muted-foreground' }
}

function eventLabel(signIn: SignIn): string {
  return signIn.event === 'refusal'
    ? t(`settings.account-security.events.${signIn.outcome}`)
    : t(`settings.account-security.events.${signIn.event}`)
}

/**
 * "Edge 158 on Windows" when both are known, otherwise what is known: the full user
 * agent for a client DOI Forge doesn't recognize.
 */
function browserLabel(signIn: SignIn): string {
  if (signIn.browser && signIn.platform) {
    return t('settings.account-security.browser-on-platform', { browser: signIn.browser, platform: signIn.platform })
  }

  return signIn.browser ?? signIn.platform ?? signIn.user_agent ?? t('settings.account-security.unknown')
}

const columns = computed<DataTableColumn<SignIn, any>[]>(() => [
  column.display({
    id: 'event',
    header: () => t('settings.account-security.event'),
    cell: ({ row }) => {
      const { icon, class: iconClass } = eventIcon(row.original)

      return h('span', { class: 'flex items-center gap-2 font-medium' }, [
        h(icon, {
          'class': ['size-4 shrink-0', iconClass],
          'aria-hidden': 'true',
        }),
        eventLabel(row.original),
      ])
    },
  }),
  ...(props.showReason
    ? [
        column.display({
          id: 'reason',
          header: () => t('sign-in-reasons.reason'),
          cell: ({ row }) => row.original.reason
            ? t(`sign-in-reasons.${row.original.reason}`)
            : '',
        }),
      ]
    : []),
  column.accessor('created_at', {
    header: () => t('settings.account-security.when'),
    cell: ({ getValue }) => h(TimeStamp, {
      value: getValue(),
    }),
  }),
  column.display({
    id: 'browser',
    header: () => t('settings.account-security.browser'),
    cell: ({ row }) => h('span', {
      class: 'block w-max max-w-xs truncate',
      title: browserLabel(row.original),
    }, browserLabel(row.original)),
  }),
  column.accessor('ip_address', {
    header: () => t('settings.account-security.ip-address'),
    cell: ({ getValue }) => h('span', { class: 'font-mono text-xs' }, getValue() ?? t('settings.account-security.unknown')),
  }),
])
</script>

<template>
  <DataTable
    :columns="columns"
    :data="signIns.data"
    :pagination="signIns.meta"
    :caption="t('settings.account-security.history-title')"
    data-test="sign-in-history"
  >
    <template #empty>
      {{ t('settings.account-security.history-empty') }}
    </template>
  </DataTable>
</template>
