<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import TimeStamp from '@/components/TimeStamp.vue'

/*
 * When something was done and, when known, by whom: "22 Dec 2026, 3 days ago, by Ada
 * Lovelace". The name is null when the log has no record of who did it.
 */
defineProps<{
  /** ISO 8601 date and time. */
  value: string
  name: string | null
}>()

const { t } = useI18n()
</script>

<template>
  <span>
    <TimeStamp :value="value" />
    <template v-if="name">
      {{ t('by-name', { name }) }}
    </template>
  </span>
</template>
