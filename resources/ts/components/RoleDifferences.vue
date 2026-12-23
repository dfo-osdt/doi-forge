<script setup lang="ts">
import { useI18n } from 'vue-i18n'

/*
 * How a User's Roles differ from the default of Submitter on every Repository, or
 * "Default" when they don't, so unusual access stands out in the Users index.
 */
defineProps<{
  differences: App.Data.Administration.RoleDifferenceData[]
}>()

const { t } = useI18n()
</script>

<template>
  <span v-if="differences.length === 0" class="text-muted-foreground">
    {{ t('administration.users.default-roles') }}
  </span>
  <ul v-else class="flex flex-col gap-1">
    <li v-for="{ role, datacite_repository_id, held } in differences" :key="`${datacite_repository_id}-${role}`">
      {{ t(held ? 'administration.users.role-held' : 'administration.users.role-removed', {
        role: t(`repository-roles.names.${role}`),
        repository: datacite_repository_id,
      }) }}
    </li>
  </ul>
</template>
