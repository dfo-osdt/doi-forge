import type { UseTimeAgoMessages, UseTimeAgoUnitNamesDefault } from '@vueuse/core'
import type { ComputedRef, MaybeRefOrGetter } from 'vue'
import { useTimeAgo } from '@vueuse/core'
import { useI18n } from 'vue-i18n'

const DIGIT_REGEX = /\d/

/**
 * VueUse's `useTimeAgo` ("3 hours ago", "yesterday") in the User's language. It
 * updates as time passes.
 */
export function useLocaleTimeAgo(date: MaybeRefOrGetter<Date>): ComputedRef<string> {
  const { t } = useI18n()

  const messages: UseTimeAgoMessages<UseTimeAgoUnitNamesDefault> = {
    justNow: t('time-ago.just-now'),
    past: n => (DIGIT_REGEX.test(n)
      ? t('time-ago.ago', [n])
      : n),
    future: n => (DIGIT_REGEX.test(n)
      ? t('time-ago.in', [n])
      : n),
    month: (n, past) => n === 1
      ? (past
          ? t('time-ago.last-month')
          : t('time-ago.next-month'))
      : `${n} ${t('time-ago.month', n)}`,
    year: (n, past) => n === 1
      ? (past
          ? t('time-ago.last-year')
          : t('time-ago.next-year'))
      : `${n} ${t('time-ago.year', n)}`,
    day: (n, past) => n === 1
      ? (past
          ? t('time-ago.yesterday')
          : t('time-ago.tomorrow'))
      : `${n} ${t('time-ago.day', n)}`,
    week: (n, past) => n === 1
      ? (past
          ? t('time-ago.last-week')
          : t('time-ago.next-week'))
      : `${n} ${t('time-ago.week', n)}`,
    hour: n => `${n} ${t('time-ago.hour', n)}`,
    minute: n => `${n} ${t('time-ago.minute', n)}`,
    second: n => `${n} ${t('time-ago.second', n)}`,
    invalid: '',
  }

  return useTimeAgo(date, { messages })
}
