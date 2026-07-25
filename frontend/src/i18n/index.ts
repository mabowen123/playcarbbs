import { createI18n } from 'vue-i18n'
import zhCN from './locales/zh-CN'
import en from './locales/en'

export type AppLocale = 'zh-CN' | 'en'

const STORAGE_KEY = 'playcarbbs.locale'

/** 把历史/浏览器可能出现的写法归一到 zh-CN | en */
export function normalizeLocale(raw: string | null | undefined): AppLocale | null {
  if (!raw) return null
  const v = String(raw).trim().replace('_', '-')
  const lower = v.toLowerCase()
  if (lower === 'en' || lower.startsWith('en-')) return 'en'
  if (lower === 'zh' || lower === 'zh-cn' || lower === 'zh-hans' || lower.startsWith('zh')) return 'zh-CN'
  if (v === 'zh-CN' || v === 'en') return v as AppLocale
  return null
}

export function getStoredLocale(): AppLocale {
  try {
    const normalized = normalizeLocale(localStorage.getItem(STORAGE_KEY))
    if (normalized) return normalized
  } catch {
    /* private mode / restricted storage */
  }
  try {
    return normalizeLocale(navigator.language) || 'zh-CN'
  } catch {
    return 'zh-CN'
  }
}

export function setStoredLocale(locale: AppLocale) {
  try {
    localStorage.setItem(STORAGE_KEY, locale)
  } catch {
    /* ignore */
  }
}

const i18n = createI18n({
  legacy: false,
  globalInjection: true,
  locale: getStoredLocale(),
  fallbackLocale: 'zh-CN',
  messages: {
    'zh-CN': zhCN,
    en,
  },
})

export default i18n
