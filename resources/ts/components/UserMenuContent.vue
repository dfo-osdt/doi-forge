<script setup lang="ts">
import type { AcceptableValue } from 'reka-ui'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Globe, LogOut, Settings, Users } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { update as updateLocale } from '@/actions/App/Http/Controllers/LocaleController'
import {
  DropdownMenuGroup,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuSeparator,
  DropdownMenuSub,
  DropdownMenuSubContent,
  DropdownMenuSubTrigger,
} from '@/components/ui/dropdown-menu'
import UserInfo from '@/components/UserInfo.vue'
import { logout } from '@/routes'
import { switchTo } from '@/routes/local'
import { edit } from '@/routes/profile'

interface Props {
  user: App.Data.Auth.UserData
}

const props = defineProps<Props>()

const { t } = useI18n()

const page = usePage()
const currentLocale = computed(() => page.props.locale)
const switchableUsers = computed(() =>
  page.props.localSignInUsers?.filter(other => other.id !== props.user.id) ?? null,
)

function switchToUser(userId: number) {
  router.flushAll()
  router.visit(switchTo(userId))
}

const locales = [
  { value: 'en', label: 'English' },
  { value: 'fr', label: 'Français' },
]

// reka-ui types the radio group's payload as the non-generic `AcceptableValue`,
// so it cannot know this group only ever emits one of `locales`.
function switchLocale(locale: AcceptableValue) {
  router.patch(updateLocale().url, { locale: locale as string })
}

function handleLogout() {
  router.flushAll()
}
</script>

<template>
  <DropdownMenuLabel class="p-0 font-normal">
    <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
      <UserInfo :user="user" :show-email="true" />
    </div>
  </DropdownMenuLabel>
  <DropdownMenuSeparator />
  <DropdownMenuGroup>
    <DropdownMenuItem :as-child="true">
      <Link class="block w-full cursor-pointer" :href="edit()" prefetch>
        <Settings class="mr-2 h-4 w-4" />
        {{ t('settings.head') }}
      </Link>
    </DropdownMenuItem>
    <DropdownMenuSub>
      <DropdownMenuSubTrigger>
        <Globe class="mr-2 h-4 w-4" />
        {{ t('language.label') }}
      </DropdownMenuSubTrigger>
      <DropdownMenuSubContent>
        <DropdownMenuRadioGroup :model-value="currentLocale" @update:model-value="switchLocale">
          <DropdownMenuRadioItem v-for="locale in locales" :key="locale.value" :value="locale.value">
            {{ locale.label }}
          </DropdownMenuRadioItem>
        </DropdownMenuRadioGroup>
      </DropdownMenuSubContent>
    </DropdownMenuSub>
    <DropdownMenuSub v-if="switchableUsers">
      <DropdownMenuSubTrigger data-test="switch-to">
        <Users class="mr-2 h-4 w-4" />
        {{ t('auth.switch-to') }}
      </DropdownMenuSubTrigger>
      <DropdownMenuSubContent>
        <DropdownMenuItem
          v-for="other in switchableUsers"
          :key="other.id"
          :disabled="!other.active"
          @select="switchToUser(other.id)"
        >
          {{ other.name }}
          <span v-if="other.is_administrator" class="ml-auto text-xs text-muted-foreground">{{ t('auth.administrator') }}</span>
          <span v-else-if="!other.active" class="ml-auto text-xs text-muted-foreground">{{ t('auth.deactivated') }}</span>
        </DropdownMenuItem>
      </DropdownMenuSubContent>
    </DropdownMenuSub>
  </DropdownMenuGroup>
  <DropdownMenuSeparator />
  <DropdownMenuItem :as-child="true">
    <Link
      class="block w-full cursor-pointer"
      :href="logout()"
      as="button"
      data-test="logout-button"
      @click="handleLogout"
    >
      <LogOut class="mr-2 h-4 w-4" />
      {{ t('auth.sign-out') }}
    </Link>
  </DropdownMenuItem>
</template>
