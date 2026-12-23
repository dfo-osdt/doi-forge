<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { Badge } from '@/components/ui/badge'

/*
 * A Repository in a table of Roles: its name, its Repository ID, and a mark when it is
 * inactive.
 */
defineProps<{
  name: string
  dataciteRepositoryId: string
  active: boolean
}>()

const { t } = useI18n()
</script>

<template>
  <div class="flex flex-col gap-1">
    <div class="flex flex-wrap items-center gap-2">
      <span class="font-medium">{{ name }}</span>
      <Badge v-if="!active" variant="outline">
        {{ t('repository-roles.inactive') }}
      </Badge>
    </div>
    <span class="font-mono text-xs text-muted-foreground">{{ dataciteRepositoryId }}</span>
  </div>
</template>
