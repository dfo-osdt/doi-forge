<script setup lang="ts">
import type { DataTableColumn } from '@/lib/dataTable'
import { useForm } from '@inertiajs/vue3'
import { Save } from '@lucide/vue'
import { computed, h } from 'vue'
import { useI18n } from 'vue-i18n'
import RepositoryRolesController from '@/actions/App/Http/Controllers/Administration/RepositoryRolesController'
import DataTable from '@/components/DataTable.vue'
import InputError from '@/components/InputError.vue'
import RepositoryLabel from '@/components/RepositoryLabel.vue'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { dataTableColumnHelper } from '@/lib/dataTable'

type RepositoryRoles = App.Data.Auth.RepositoryRolesData
type RepositoryRole = App.Enums.RepositoryRole

/*
 * The Roles a User holds on every Repository, as checkboxes an Administrator changes and
 * saves together. The form holds only the Roles ticked or unticked, so saving never undoes
 * what another Administrator changed meanwhile.
 */
const props = defineProps<{
  userId: number
  repositoryRoles: RepositoryRoles[]
}>()

const ROLES: RepositoryRole[] = ['submitter', 'editor', 'approver']

const { t, locale } = useI18n()
const column = dataTableColumnHelper<RepositoryRoles>()

const form = useForm<{ changes: { datacite_repository_id: string, role: RepositoryRole, granted: boolean }[] }>({
  changes: [],
})

const errorMessage = computed(() => Object.values(form.errors)[0])

function repositoryName(repository: RepositoryRoles): string {
  return locale.value === 'fr'
    ? repository.name_fr
    : repository.name_en
}

/**
 * Whether a Role is ticked: as the Administrator left it if they changed it, or else
 * whether the User holds it.
 */
function isTicked(repository: RepositoryRoles, role: RepositoryRole): boolean {
  return form.changes.find(change => change.datacite_repository_id === repository.datacite_repository_id && change.role === role)?.granted
    ?? repository.roles.includes(role)
}

/**
 * Tick or untick a Role. Putting it back as the User holds it leaves nothing to save.
 */
function setRole(repository: RepositoryRoles, role: RepositoryRole, granted: boolean): void {
  const otherChanges = form.changes.filter(change => change.datacite_repository_id !== repository.datacite_repository_id || change.role !== role)

  form.changes = granted === repository.roles.includes(role)
    ? otherChanges
    : [
        ...otherChanges,
        { datacite_repository_id: repository.datacite_repository_id, role, granted },
      ]
}

function save(): void {
  form.submit(RepositoryRolesController.update(props.userId), {
    preserveScroll: true,
    onSuccess: () => form.reset(),
  })
}

const columns = computed<DataTableColumn<RepositoryRoles, any>[]>(() => [
  column.accessor(repositoryName, {
    id: 'name',
    header: () => t('repository-roles.repository'),
    cell: ({ row, getValue }) => h(RepositoryLabel, {
      name: getValue(),
      dataciteRepositoryId: row.original.datacite_repository_id,
      active: row.original.active,
    }),
  }),
  ...ROLES.map(role => column.display({
    id: role,
    header: () => t(`repository-roles.names.${role}`),
    cell: ({ row }) => h(Checkbox, {
      'modelValue': isTicked(row.original, role),
      // A tick made while saving would be lost when the form resets.
      'disabled': form.processing,
      'onUpdate:modelValue': (value: boolean | 'indeterminate') => setRole(row.original, role, value === true),
      'aria-label': t('repository-roles.role-on-repository', {
        role: t(`repository-roles.names.${role}`),
        repository: repositoryName(row.original),
      }),
      'data-test': `role-${row.original.datacite_repository_id}-${role}`,
    }),
  })),
])
</script>

<template>
  <form class="flex flex-col gap-4" data-test="change-roles" @submit.prevent="save">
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

    <InputError role="alert" :message="errorMessage" />

    <div v-if="repositoryRoles.length" class="flex items-center gap-4">
      <Button type="submit" :disabled="form.processing" data-test="save-roles">
        <Save class="size-4" aria-hidden="true" />
        {{ t('administration.user.save-roles') }}
      </Button>

      <p role="status" class="text-sm text-muted-foreground">
        <template v-if="form.recentlySuccessful">
          {{ t('administration.user.roles-saved') }}
        </template>
      </p>
    </div>
  </form>
</template>
