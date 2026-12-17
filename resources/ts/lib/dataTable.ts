import type { CellData, ColumnDef, RowData } from '@tanstack/vue-table'
import { createColumnHelper, tableFeatures } from '@tanstack/vue-table'

/**
 * The TanStack Table features every DataTable uses. Laravel paginates on the server,
 * so the core row model is enough; add sorting or filtering features here when a
 * table needs them.
 */
export const dataTableFeatures = tableFeatures({})

export type DataTableFeatures = typeof dataTableFeatures

export type DataTableColumn<TData extends RowData, TValue extends CellData = CellData> = ColumnDef<DataTableFeatures, TData, TValue>

/**
 * A typed column helper for a DataTable's rows.
 */
export function dataTableColumnHelper<TData extends RowData>() {
  return createColumnHelper<DataTableFeatures, TData>()
}
