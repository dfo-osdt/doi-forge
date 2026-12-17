import { useI18n } from 'vue-i18n'

/**
 * Formats an ISO 8601 date and time from the server as a date and short time in the
 * User's language, in their browser's time zone.
 */
export function useFormatDateTime(
  dateStyle: Intl.DateTimeFormatOptions['dateStyle'] = 'long',
): (isoDateTime: string) => string {
  const { locale } = useI18n()

  return (isoDateTime: string): string => new Intl.DateTimeFormat(`${locale.value}-CA`, {
    dateStyle,
    timeStyle: 'short',
  }).format(new Date(isoDateTime))
}
