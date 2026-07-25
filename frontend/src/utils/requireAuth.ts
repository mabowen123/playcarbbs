import { ElMessage } from 'element-plus'
import type { Router } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import i18n from '../i18n'

/** 写操作前校验登录；未登录跳转登录并带 redirect */
export function requireAuth(router: Router, redirect?: string): boolean {
  const auth = useAuthStore()
  if (auth.token) return true
  const t = i18n.global.t as (k: string) => string
  ElMessage.warning(t('auth.loginRequired'))
  router.push({
    path: '/login',
    query: { redirect: redirect || router.currentRoute.value.fullPath },
  })
  return false
}
