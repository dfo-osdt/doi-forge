<script setup lang="ts">
import type { DataTableColumn } from '@/lib/dataTable'
import type { BreadcrumbItem } from '@/types'
import { Form, Head } from '@inertiajs/vue3'
import { Download, Search } from '@lucide/vue'
import { computed, h } from 'vue'
import { useI18n } from 'vue-i18n'
import UserController from '@/actions/App/Http/Controllers/Administration/UserController'
import DataTable from '@/components/DataTable.vue'
import DirectorySearch from '@/components/DirectorySearch.vue'
import Heading from '@/components/Heading.vue'
import RoleDifferences from '@/components/RoleDifferences.vue'
import TextLink from '@/components/TextLink.vue'
import TimeStamp from '@/components/TimeStamp.vue'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import AdministrationLayout from '@/layouts/administration/Layout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { dataTableColumnHelper } from '@/lib/dataTable'
import { exportMethod, index, show } from '@/routes/administration/users'

type UserSummary = App.Data.Administration.UserSummaryData
type UserFilters = App.Data.Administration.UserFiltersData

/*
 * The Users index, which Administrators use for the six-month account review:
 * each User's access, last sign-in, and when and by whom they were added. It shows only
 * the Roles that differ from the default; the CSV export lists them all and keeps the
 * current search and filters, so the review can be filed as evidence.
 */
const props = defineProps<{
  users: Spatie.LaravelData.PaginatedDataCollection<number, UserSummary>
  filters: UserFilters
}>()

const { t } = useI18n()
const column = dataTableColumnHelper<UserSummary>()

const filterOptions = [
  { name: 'administrator', label: 'administration.users.filter-administrator' },
  { name: 'editor_or_approver', label: 'administration.users.filter-editor-or-approver' },
  { name: 'deactivated', label: 'administration.users.filter-deactivated' },
  { name: 'never_signed_in', label: 'administration.users.filter-never-signed-in' },
] as const

/**
 * The export URL with only the filters in use, so the CSV holds the rows on screen.
 */
const exportUrl = computed(() => exportMethod.url({
  query: {
    search: props.filters.search || undefined,
    ...Object.fromEntries(filterOptions
      .filter(option => props.filters[option.name])
      .map(option => [option.name, 1])),
  },
}))

const breadcrumbItems = computed<BreadcrumbItem[]>(() => [
  {
    title: t('administration.users.head'),
    href: index(),
  },
])

const columns = computed<DataTableColumn<UserSummary, any>[]>(() => [
  column.accessor('name', {
    header: () => t('administration.users.name'),
    cell: ({ row, getValue }) => h(TextLink, {
      href: show(row.original.id),
    }, () => getValue()),
  }),
  column.accessor('email', {
    header: () => t('administration.users.email'),
    cell: ({ getValue }) => h('span', { class: 'break-all' }, getValue()),
  }),
  column.accessor('is_administrator', {
    header: () => t('administration.users.administrator'),
    cell: ({ getValue }) => getValue()
      ? t('administration.user.yes')
      : t('administration.user.no'),
  }),
  column.accessor('role_differences', {
    header: () => t('repository-roles.roles'),
    cell: ({ row }) => h(RoleDifferences, { differences: row.original.role_differences }),
  }),
  column.accessor('active', {
    header: () => t('administration.users.deactivated'),
    cell: ({ getValue }) => getValue()
      ? t('administration.user.no')
      : t('administration.user.yes'),
  }),
  column.accessor('last_signed_in_at', {
    header: () => t('administration.user.last-signed-in'),
    cell: ({ row, getValue }) => {
      const lastSignedInAt = getValue()

      return row.original.has_signed_in && lastSignedInAt
        ? h(TimeStamp, { value: lastSignedInAt })
        : h('span', { class: 'text-muted-foreground' }, t('administration.user.never-signed-in'))
    },
  }),
  column.accessor('created_at', {
    header: () => t('administration.user.added'),
    cell: ({ getValue }) => h(TimeStamp, {
      value: getValue(),
    }),
  }),
  column.accessor('added_by_name', {
    header: () => t('administration.users.added-by'),
    cell: ({ getValue }) => getValue() ?? '',
  }),
])
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head :title="t('administration.users.head')" />

    <h1 class="sr-only">
      {{ t('administration.users.head') }}
    </h1>

    <AdministrationLayout wide>
      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('administration.users.head')"
          :description="t('administration.users.description')"
        />

        <Form
          v-bind="UserController.index.form()"
          role="search"
          class="flex flex-col gap-4"
          :options="{ preserveScroll: true }"
        >
          <div class="flex items-end gap-2">
            <div class="grid flex-1 gap-2">
              <Label for="search">{{ t('administration.users.search-label') }}</Label>
              <Input
                id="search"
                name="search"
                type="search"
                :default-value="filters.search"
                :placeholder="t('administration.users.search-placeholder')"
              />
            </div>
            <Button type="submit" variant="secondary" data-test="search-users">
              <Search class="size-4" aria-hidden="true" />
              {{ t('administration.users.search') }}
            </Button>
          </div>

          <fieldset class="flex flex-wrap items-center gap-x-6 gap-y-2">
            <legend class="sr-only">
              {{ t('administration.users.filters') }}
            </legend>
            <div v-for="option in filterOptions" :key="option.name" class="flex items-center gap-2">
              <Checkbox
                :id="`filter-${option.name}`"
                :name="option.name"
                value="1"
                :default-value="filters[option.name]"
                :data-test="`filter-${option.name}`"
              />
              <Label :for="`filter-${option.name}`" class="font-normal">
                {{ t(option.label) }}
              </Label>
            </div>
          </fieldset>
        </Form>

        <div class="flex justify-end">
          <Button as="a" :href="exportUrl" variant="outline" download data-test="export-users">
            <Download class="size-4" aria-hidden="true" />
            {{ t('administration.users.export') }}
          </Button>
        </div>

        <DataTable
          :columns="columns"
          :data="users.data"
          :pagination="users.meta"
          :caption="t('administration.users.head')"
          data-test="users"
        >
          <template #empty>
            {{ t('administration.users.empty') }}
          </template>
        </DataTable>
      </div>

      <DirectorySearch />
    </AdministrationLayout>
  </AppLayout>
</template>
