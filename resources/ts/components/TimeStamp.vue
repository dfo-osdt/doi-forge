<script setup lang="ts">
import { useFormatDateTime } from '@/composables/useFormatDateTime'
import { useLocaleTimeAgo } from '@/composables/useLocaleTimeAgo'

/*
 * A moment from the server: its date and time, and how long ago it was.
 */
const props = defineProps<{
  /** ISO 8601 date and time. */
  value: string
}>()

const formatDateTime = useFormatDateTime('medium')
const timeAgo = useLocaleTimeAgo(() => new Date(props.value))
</script>

<template>
  <time :datetime="value" class="flex flex-col whitespace-nowrap">
    <span>{{ formatDateTime(value) }}</span>
    <span class="text-muted-foreground">{{ timeAgo }}</span>
  </time>
</template>
