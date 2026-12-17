<script setup lang="ts">
import type { BreadcrumbItem } from '@/types'
import { usePage } from '@inertiajs/vue3'
import AppContent from '@/components/AppContent.vue'
import AppShell from '@/components/AppShell.vue'
import AppSidebar from '@/components/AppSidebar.vue'
import AppSidebarHeader from '@/components/AppSidebarHeader.vue'
import IdleSignOutWarning from '@/components/IdleSignOutWarning.vue'
import PreviousSignInNotice from '@/components/PreviousSignInNotice.vue'

interface Props {
  breadcrumbs?: BreadcrumbItem[]
}

withDefaults(defineProps<Props>(), {
  breadcrumbs: () => [],
})

const page = usePage()
</script>

<template>
  <AppShell variant="sidebar">
    <AppSidebar />
    <AppContent variant="sidebar" class="overflow-x-hidden">
      <AppSidebarHeader :breadcrumbs="breadcrumbs" />
      <PreviousSignInNotice />
      <slot />
    </AppContent>
    <IdleSignOutWarning v-if="page.props.idleSignOut" :idle-sign-out="page.props.idleSignOut" />
  </AppShell>
</template>
