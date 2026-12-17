<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { useIdleSignOut } from '@/composables/useIdleSignOut'
import { login, logout } from '@/routes'

/*
 * The idle timer of the authenticated layout (design.md §11.5, AC-12): warns the User
 * after a period of inactivity, and signs them out of DOI Forge, not Entra, if they
 * don't choose to stay signed in.
 */
const props = defineProps<{
  idleSignOut: App.Data.Auth.IdleSignOutData
}>()

const { t } = useI18n()

function signOut(data: { idle: boolean }, onFinish?: () => void): void {
  router.flushAll()
  router.post(logout().url, data, { onFinish })
}

const { isWarning, secondsLeft, restartIdleTimer } = useIdleSignOut(props.idleSignOut, {
  signOut: () => new Promise(resolve => signOut({ idle: true }, resolve)),
  signedOutElsewhere: () => router.visit(login()),
})

/**
 * Restarts the idle timer in every tab and the server session: the request restarts the
 * session lifetime, which only requests extend.
 */
function staySignedIn(): void {
  restartIdleTimer()
  router.reload({
    only: ['auth'],
  })
}

const timeLeft = computed(() => {
  const minutes = Math.floor(secondsLeft.value / 60)
  const seconds = secondsLeft.value % 60

  return `${minutes}:${String(seconds).padStart(2, '0')}`
})

/** Closing the warning, with Escape for one, shows the User is there: it keeps them signed in. */
function onOpenChange(isOpen: boolean): void {
  if (!isOpen) {
    staySignedIn()
  }
}
</script>

<template>
  <Dialog :open="isWarning" @update:open="onOpenChange">
    <DialogContent :show-close-button="false" data-test="idle-sign-out-warning">
      <DialogHeader>
        <DialogTitle>{{ t('idle-sign-out.title') }}</DialogTitle>
        <DialogDescription>
          {{ t('idle-sign-out.description', { time: timeLeft }) }}
        </DialogDescription>
      </DialogHeader>
      <DialogFooter class="gap-2">
        <Button variant="outline" @click="signOut({ idle: false })">
          {{ t('idle-sign-out.sign-out') }}
        </Button>
        <Button @click="staySignedIn">
          {{ t('idle-sign-out.stay-signed-in') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
