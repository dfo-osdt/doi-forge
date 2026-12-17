<script setup lang="ts">
import type { NavItem } from '@/types'
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Heading from '@/components/Heading.vue'
import { Button } from '@/components/ui/button'
import { Separator } from '@/components/ui/separator'
import { useCurrentUrl } from '@/composables/useCurrentUrl'
import { toUrl } from '@/lib/utils'
import { show as showAccountSecurity } from '@/routes/account-security'
import { edit as editAppearance } from '@/routes/appearance'
import { edit as editProfile } from '@/routes/profile'

withDefaults(defineProps<{
  /** Widens the content for pages with tables, such as Account security. */
  wide?: boolean
}>(), {
  wide: false,
})

const { t } = useI18n()

const sidebarNavItems = computed<NavItem[]>(() => [
  {
    title: t('settings.profile.nav'),
    href: editProfile(),
  },
  {
    title: t('appearance.label'),
    href: editAppearance(),
  },
  {
    title: t('settings.account-security.head'),
    href: showAccountSecurity(),
  },
])

const { isCurrentOrParentUrl } = useCurrentUrl()
</script>

<template>
  <div class="px-4 py-6">
    <Heading
      :title="t('settings.head')"
      :description="t('settings.description')"
    />

    <div class="flex flex-col lg:flex-row lg:gap-12">
      <aside class="w-full max-w-xl lg:w-48 lg:shrink-0">
        <nav
          class="flex flex-col gap-1"
          :aria-label="t('settings.head')"
        >
          <Button
            v-for="item in sidebarNavItems"
            :key="toUrl(item.href)"
            variant="ghost"
            class="w-full justify-start" :class="[
              { 'bg-muted': isCurrentOrParentUrl(item.href) },
            ]"
            as-child
          >
            <Link :href="item.href">
              <component :is="item.icon" class="h-4 w-4" />
              {{ item.title }}
            </Link>
          </Button>
        </nav>
      </aside>

      <Separator class="my-6 lg:hidden" />

      <div class="min-w-0 flex-1" :class="wide ? 'md:max-w-4xl' : 'md:max-w-2xl'">
        <section class="flex flex-col gap-12" :class="wide ? 'max-w-4xl' : 'max-w-xl'">
          <slot />
        </section>
      </div>
    </div>
  </div>
</template>
