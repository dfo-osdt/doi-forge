<script setup lang="ts">
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { useInitials } from '@/composables/useInitials'

interface Props {
  user: App.Data.Auth.UserData
  showEmail?: boolean
}

withDefaults(defineProps<Props>(), {
  showEmail: false,
})

const { getInitials } = useInitials()
</script>

<template>
  <Avatar class="h-8 w-8 overflow-hidden rounded-lg">
    <AvatarFallback class="rounded-lg text-black dark:text-white">
      {{ getInitials(user.first_name, user.last_name) }}
    </AvatarFallback>
  </Avatar>

  <div class="grid flex-1 text-left text-sm leading-tight">
    <span class="truncate font-medium">{{ user.first_name }} {{ user.last_name }}</span>
    <span v-if="showEmail" class="truncate text-xs text-muted-foreground">{{
      user.email
    }}</span>
  </div>
</template>
