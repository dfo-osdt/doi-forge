<script setup lang="ts">
import type { NavItem } from '@/types'
import { Link, usePage } from '@inertiajs/vue3'
import { BookOpen, LayoutGrid, ShieldCheck } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import AppLogo from '@/components/AppLogo.vue'
import NavFooter from '@/components/NavFooter.vue'
import NavMain from '@/components/NavMain.vue'
import NavUser from '@/components/NavUser.vue'
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarHeader,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '@/components/ui/sidebar'
import { administration, dashboard } from '@/routes'

const { t } = useI18n()
const page = usePage()

/** The Administration entry is shown only to Administrators; its routes refuse anyone else. */
const mainNavItems = computed<NavItem[]>(() => [
  {
    title: t('navigation.dashboard'),
    href: dashboard(),
    icon: LayoutGrid,
  },
  ...(page.props.auth.user?.is_administrator
    ? [
        {
          title: t('navigation.administration'),
          href: administration(),
          icon: ShieldCheck,
        },
      ]
    : []),
])

const footerNavItems: NavItem[] = [
  {
    title: 'Documentation',
    href: 'https://laravel.com/docs/starter-kits#vue',
    icon: BookOpen,
  },
]
</script>

<template>
  <Sidebar collapsible="icon" variant="inset">
    <SidebarHeader>
      <SidebarMenu>
        <SidebarMenuItem>
          <SidebarMenuButton size="lg" as-child>
            <Link :href="dashboard()">
              <AppLogo />
            </Link>
          </SidebarMenuButton>
        </SidebarMenuItem>
      </SidebarMenu>
    </SidebarHeader>

    <SidebarContent>
      <NavMain :items="mainNavItems" />
    </SidebarContent>

    <SidebarFooter>
      <NavFooter :items="footerNavItems" />
      <NavUser />
    </SidebarFooter>
  </Sidebar>
  <slot />
</template>
