<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance'

const { appearance, options, updateAppearance } = useAppearance()
</script>

<template>
  <div
    class="inline-flex gap-1 rounded-lg bg-muted p-1"
  >
    <button
      v-for="{ value, Icon, label } in options"
      :key="value"
      class="flex items-center rounded-md px-3.5 py-1.5 transition-colors" :class="[
        appearance === value
          ? 'bg-background text-foreground shadow-xs'
          : 'text-foreground/70 hover:bg-background/60 hover:text-foreground',
      ]"
      @click="updateAppearance(value)"
    >
      <component :is="Icon" class="-ml-1 h-4 w-4" />
      <span class="ml-1.5 text-sm">{{ label }}</span>
    </button>
  </div>
</template>
