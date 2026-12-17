<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { History } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import TextLink from '@/components/TextLink.vue'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { useFormatDateTime } from '@/composables/useFormatDateTime'
import { show as showAccountSecurity } from '@/routes/account-security'

/*
 * After signing in, tells the User when they last signed in, so they can spot a
 * sign-in that was not theirs (AC-09). It shows on the page the sign-in lands on only.
 */
const { t } = useI18n()
const formatDateTime = useFormatDateTime()
const page = usePage()
const previousSignInAt = computed(() => page.flash.previousSignInAt)
</script>

<template>
  <div v-if="previousSignInAt" class="px-4 pt-4">
    <Alert role="status" data-test="previous-sign-in">
      <History class="size-4" aria-hidden="true" />
      <AlertDescription>
        <p>
          {{ t('previous-sign-in.notice', { time: formatDateTime(previousSignInAt) }) }}
          <TextLink :href="showAccountSecurity()">
            {{ t('previous-sign-in.review') }}
          </TextLink>
        </p>
      </AlertDescription>
    </Alert>
  </div>
</template>
