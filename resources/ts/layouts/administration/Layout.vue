<script setup lang="ts">
import type { NavItem } from '@/types'
import { Link } from '@inertiajs/vue3'
import { Activity, Database, Users } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Heading from '@/components/Heading.vue'
import { Button } from '@/components/ui/button'
import { Separator } from '@/components/ui/separator'
import { useCurrentUrl } from '@/composables/useCurrentUrl'
import { toUrl } from '@/lib/utils'
import { index as repositoriesIndex } from '@/routes/administration/repositories'
import { index as usersIndex } from '@/routes/administration/users'
import { index as horizon } from '@/routes/horizon'

/*
 * The Administration section, for Administrators only. Horizon is its
 * own app, so its link leaves DOI Forge's pages.
 */
withDefaults(defineProps<{
  /** Widens the content for pages with many-column tables, such as the Users index. */
  wide?: boolean
}>(), {
  wide: false,
})

const { t } = useI18n()

const sectionNavItems = computed<NavItem[]>(() => [
  {
    title: t('administration.users.nav'),
    href: usersIndex(),
    icon: Users,
  },
  {
    title: t('administration.repositories.nav'),
    href: repositoriesIndex(),
    icon: Database,
  },
])

const monitoringNavItems = computed<NavItem[]>(() => [
  {
    title: t('administration.horizon'),
    href: horizon(),
    icon: Activity,
  },
])

const { isCurrentOrParentUrl } = useCurrentUrl()
</script>

<template>
  <div class="px-4 py-6">
    <Heading
      :title="t('administration.head')"
      :description="t('administration.description')"
    />

    <div class="flex flex-col lg:flex-row lg:gap-12">
      <aside class="w-full max-w-xl lg:w-48 lg:shrink-0">
        <nav
          class="flex flex-col gap-1"
          :aria-label="t('administration.head')"
        >
          <Button
            v-for="item in sectionNavItems"
            :key="toUrl(item.href)"
            variant="ghost"
            class="w-full justify-start" :class="[
              { 'bg-muted': isCurrentOrParentUrl(item.href) },
            ]"
            as-child
          >
            <Link :href="item.href">
              <component :is="item.icon" class="size-4" aria-hidden="true" />
              {{ item.title }}
            </Link>
          </Button>
          <Button
            v-for="item in monitoringNavItems"
            :key="toUrl(item.href)"
            variant="ghost"
            class="w-full justify-start"
            as-child
          >
            <a :href="toUrl(item.href)">
              <component :is="item.icon" class="size-4" aria-hidden="true" />
              {{ item.title }}
            </a>
          </Button>
        </nav>
      </aside>

      <Separator class="my-6 lg:hidden" />

      <div class="min-w-0 flex-1" :class="wide ? 'max-w-7xl' : 'max-w-4xl'">
        <section class="flex flex-col gap-12">
          <slot />
        </section>
      </div>
    </div>
  </div>
</template>
