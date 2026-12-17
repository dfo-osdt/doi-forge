import { useI18n } from 'vue-i18n'

/**
 * Formats an ISO 8601 date and time from the server as a long date and short time in
 * the User's language, in their browser's time zone.
 */
export function useFormatDateTime(): (isoDateTime: string) => string {
  const { locale } = useI18n()

  return (isoDateTime: string): string => new Intl.DateTimeFormat(`${locale.value}-CA`, {
    dateStyle: 'long',
    timeStyle: 'short',
  }).format(new Date(isoDateTime))
}
