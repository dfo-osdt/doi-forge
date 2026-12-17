import type { ComputedRef } from 'vue'
import { throttleFilter, useIdle, useIntervalFn, useLocalStorage, useTimestamp } from '@vueuse/core'
import { computed, watch } from 'vue'

/**
 * When the User was last active, shared by every DOI Forge tab through local storage so
 * that working in one tab keeps the others from signing the User out.
 */
const LAST_ACTIVITY_STORAGE_KEY = 'doi-forge.last-activity-at'

/**
 * When a tab last signed the User out for inactivity. The other tabs reach the same
 * sign-out time, see it, and stop instead of sending a sign-out with a stale CSRF token.
 */
const IDLE_SIGNED_OUT_STORAGE_KEY = 'doi-forge.idle-signed-out-at'

/** Lets one tab at a time sign out, so two tabs never sign out at the same moment. */
const IDLE_SIGN_OUT_LOCK = 'doi-forge.idle-sign-out'

const ACTIVITY_EVENTS = [
  'pointerdown',
  'pointermove',
  'keydown',
  'wheel',
  'scroll',
  'touchstart',
] as const

export interface UseIdleSignOutReturn {
  /** True once the User has been inactive for the idle time, until they stay signed in. */
  isWarning: ComputedRef<boolean>
  /** Whole seconds left before the idle sign-out, while the warning shows. */
  secondsLeft: ComputedRef<number>
  /** Restarts the idle time in every tab, closing the warning. It doesn't touch the server session. */
  restartIdleTimer: () => void
}

/**
 * The idle timer (design.md §11.5, AC-12): after `idle_seconds` without activity in any
 * tab it warns the User, and `warning_seconds` later one tab signs them out. While the
 * warning shows, only `restartIdleTimer` counts as activity, so a stray mouse movement
 * cannot dismiss it.
 *
 * `actions.signOut` signs the User out for inactivity and must resolve only once the
 * session has ended: the other tabs wait for it before checking. `actions.signedOutElsewhere`
 * leaves the page after another tab has signed the User out.
 */
export function useIdleSignOut(
  idleSignOut: App.Data.Auth.IdleSignOutData,
  actions: { signOut: () => Promise<void>, signedOutElsewhere: () => void },
): UseIdleSignOutReturn {
  const lastActivityAt = useLocalStorage(LAST_ACTIVITY_STORAGE_KEY, Date.now())
  const now = useTimestamp({
    scheduler: callback => useIntervalFn(callback, 1000),
  })

  const idleMilliseconds = computed(() => now.value - lastActivityAt.value)
  const signOutAfterMilliseconds = (idleSignOut.idle_seconds + idleSignOut.warning_seconds) * 1000
  const isWarning = computed(() => idleMilliseconds.value >= idleSignOut.idle_seconds * 1000)
  const secondsLeft = computed(() => Math.max(0, Math.ceil((signOutAfterMilliseconds - idleMilliseconds.value) / 1000)))

  function restartIdleTimer(): void {
    lastActivityAt.value = Date.now()
  }

  // Loading a page is activity: it also replaces a time left behind by an earlier session.
  restartIdleTimer()

  /*
   * VueUse's `useIdle` detects this tab's activity, including coming back to the tab.
   * Its own `idle` flag is per tab, so the warning is driven by the shared time instead.
   */
  const { lastActive } = useIdle(idleSignOut.idle_seconds * 1000, {
    events: [...ACTIVITY_EVENTS],
    eventFilter: throttleFilter(1000),
  })

  watch(lastActive, (activeAt) => {
    if (!isWarning.value) {
      lastActivityAt.value = activeAt
    }
  })

  /**
   * Signs out unless another tab already has since the last activity. The lock is held
   * until the sign-out finishes, so a tab that waited for it finds the session ended.
   */
  async function signOutUnlessDoneElsewhere(): Promise<void> {
    const idleSignedOutAt = Number(localStorage.getItem(IDLE_SIGNED_OUT_STORAGE_KEY) ?? 0)

    if (idleSignedOutAt >= lastActivityAt.value) {
      actions.signedOutElsewhere()

      return
    }

    localStorage.setItem(IDLE_SIGNED_OUT_STORAGE_KEY, String(Date.now()))
    await actions.signOut()
  }

  let hasSignedOut = false

  watch(idleMilliseconds, (idle) => {
    if (hasSignedOut || idle < signOutAfterMilliseconds) {
      return
    }

    hasSignedOut = true

    if ('locks' in navigator) {
      navigator.locks.request(IDLE_SIGN_OUT_LOCK, signOutUnlessDoneElsewhere)
    }
    else {
      signOutUnlessDoneElsewhere()
    }
  })

  return {
    isWarning,
    secondsLeft,
    restartIdleTimer,
  }
}
