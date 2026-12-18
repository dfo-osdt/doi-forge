<script setup lang="ts">
import type { DataTableColumn } from '@/lib/dataTable'
import type { BreadcrumbItem } from '@/types'
import { Form, Head } from '@inertiajs/vue3'
import { Search } from '@lucide/vue'
import { computed, h } from 'vue'
import { useI18n } from 'vue-i18n'
import UserController from '@/actions/App/Http/Controllers/Administration/UserController'
import DataTable from '@/components/DataTable.vue'
import Heading from '@/components/Heading.vue'
import TextLink from '@/components/TextLink.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import AdministrationLayout from '@/layouts/administration/Layout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { dataTableColumnHelper } from '@/lib/dataTable'
import { index, show } from '@/routes/administration/users'

type UserSummary = App.Data.Administration.UserSummaryData

defineProps<{
  users: Spatie.LaravelData.PaginatedDataCollection<number, UserSummary>
  search: string
}>()

const { t } = useI18n()
const column = dataTableColumnHelper<UserSummary>()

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
])
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head :title="t('administration.users.head')" />

    <h1 class="sr-only">
      {{ t('administration.users.head') }}
    </h1>

    <AdministrationLayout>
      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('administration.users.head')"
          :description="t('administration.users.description')"
        />

        <Form
          v-bind="UserController.index.form()"
          role="search"
          class="flex items-end gap-2"
          :options="{ preserveScroll: true }"
        >
          <div class="grid flex-1 gap-2">
            <Label for="search">{{ t('administration.users.search-label') }}</Label>
            <Input
              id="search"
              name="search"
              type="search"
              :default-value="search"
              :placeholder="t('administration.users.search-placeholder')"
            />
          </div>
          <Button type="submit" variant="secondary" data-test="search-users">
            <Search class="size-4" aria-hidden="true" />
            {{ t('administration.users.search') }}
          </Button>
        </Form>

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
    </AdministrationLayout>
  </AppLayout>
</template>
