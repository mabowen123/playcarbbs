import type { ComposerTranslation } from 'vue-i18n'

/** 将 ISO / 可解析时间格式化为相对时间（依赖 i18n post.* 键） */
export function formatRelativeTime(
  input: string | number | Date | null | undefined,
  t: ComposerTranslation,
): string {
  if (input == null || input === '') return ''
  const d = input instanceof Date ? input : new Date(input)
  const ts = d.getTime()
  if (Number.isNaN(ts)) return String(input)

  const diffSec = Math.max(0, Math.floor((Date.now() - ts) / 1000))
  if (diffSec < 60) return t('post.justNow')
  const mins = Math.floor(diffSec / 60)
  if (mins < 60) return t('post.minutesAgo', { n: mins })
  const hours = Math.floor(mins / 60)
  if (hours < 24) return t('post.hoursAgo', { n: hours })
  const days = Math.floor(hours / 24)
  if (days < 30) return t('post.daysAgo', { n: days })
  try {
    return d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' })
  } catch {
    return d.toISOString().slice(0, 10)
  }
}
