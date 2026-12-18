<script setup lang="ts" generic="TData extends RowData">
import type { RowData } from '@tanstack/vue-table'
import type { DataTableColumn, DataTableFeatures } from '@/lib/dataTable'
import { router } from '@inertiajs/vue3'
import { FlexRender, useTable } from '@tanstack/vue-table'
import { toRef } from 'vue'
import { useI18n } from 'vue-i18n'
import {
  Pagination,
  PaginationContent,
  PaginationEllipsis,
  PaginationItem,
  PaginationNext,
  PaginationPrevious,
} from '@/components/ui/pagination'
import {
  Table,
  TableBody,
  TableCaption,
  TableCell,
  TableEmpty,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { dataTableFeatures } from '@/lib/dataTable'

/*
 * shadcn's Data Table: TanStack Table renders the rows, and a Laravel paginator's
 * `meta` drives the pagination, visiting the chosen page with Inertia.
 */
const props = defineProps<{
  columns: DataTableColumn<TData, any>[]
  data: TData[]
  /** Read by screen readers to name the table. */
  caption: string
  /** A Laravel paginator's meta, for tables paginated on the server. */
  pagination?: Illuminate.LengthAwarePaginator<number, TData>['meta']
}>()

const { t } = useI18n()

const table = useTable<DataTableFeatures, TData>({
  features: dataTableFeatures,
  columns: toRef(() => props.columns),
  data: toRef(() => props.data),
})

/**
 * Visit another page, keeping the rest of the query string, such as a search.
 */
function visitPage(page: number): void {
  if (!props.pagination) {
    return
  }

  const query = Object.fromEntries(new URLSearchParams(window.location.search))

  router.get(props.pagination.path, { ...query, page }, { preserveScroll: true, preserveState: true })
}
</script>

<template>
  <div class="flex flex-col gap-4">
    <div class="rounded-md border">
      <Table>
        <TableCaption class="sr-only">
          {{ caption }}
        </TableCaption>
        <TableHeader class="bg-muted/50">
          <TableRow v-for="headerGroup in table.getHeaderGroups()" :key="headerGroup.id" class="hover:bg-transparent">
            <TableHead
              v-for="header in headerGroup.headers"
              :key="header.id"
              scope="col"
              class="px-3 text-muted-foreground"
            >
              <FlexRender v-if="!header.isPlaceholder" :header="header" />
            </TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <template v-if="table.getRowModel().rows.length">
            <TableRow v-for="row in table.getRowModel().rows" :key="row.id">
              <TableCell v-for="cell in row.getAllCells()" :key="cell.id" class="px-3 align-top">
                <FlexRender :cell="cell" />
              </TableCell>
            </TableRow>
          </template>
          <TableEmpty v-else :colspan="columns.length">
            <slot name="empty" />
          </TableEmpty>
        </TableBody>
      </Table>
    </div>

    <Pagination
      v-if="pagination && pagination.last_page > 1"
      v-slot="{ page }"
      :total="pagination.total"
      :items-per-page="pagination.per_page"
      :page="pagination.current_page"
      :aria-label="t('data-table.pages')"
      @update:page="visitPage"
    >
      <PaginationContent v-slot="{ items }">
        <PaginationPrevious :aria-label="t('data-table.previous')">
          <span>{{ t('data-table.previous') }}</span>
        </PaginationPrevious>
        <template v-for="(item, index) in items" :key="index">
          <PaginationItem
            v-if="item.type === 'page'"
            :value="item.value"
            :is-active="item.value === page"
            :aria-label="t('data-table.page', { page: item.value })"
          >
            {{ item.value }}
          </PaginationItem>
          <PaginationEllipsis v-else :index="index">
            <span aria-hidden="true">…</span>
            <span class="sr-only">{{ t('data-table.more-pages') }}</span>
          </PaginationEllipsis>
        </template>
        <PaginationNext :aria-label="t('data-table.next')">
          <span>{{ t('data-table.next') }}</span>
        </PaginationNext>
      </PaginationContent>
    </Pagination>
  </div>
</template>
