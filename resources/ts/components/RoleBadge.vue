<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { Badge } from '@/components/ui/badge'

/*
 * A Role a User holds. Approver is in colour so it stands out: only an Approver can make a
 * DOI permanent.
 */
defineProps<{
  role: App.Enums.RepositoryRole
}>()

const { t } = useI18n()
</script>

<template>
  <Badge :variant="role === 'approver' ? 'default' : 'secondary'">
    {{ t(`repository-roles.names.${role}`) }}
  </Badge>
</template>
