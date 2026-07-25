/** 站内政策路由（注册勾选链接，不跳转外站） */
export const POLICY_ROUTES = {
  terms: '/policy/terms',
  privacy: '/policy/privacy',
  cookie: '/policy/cookie',
} as const

export type PolicySlug = keyof typeof POLICY_ROUTES

export const POLICY_SLUGS = ['terms', 'privacy', 'cookie'] as const

export function isPolicySlug(s: string): s is PolicySlug {
  return (POLICY_SLUGS as readonly string[]).includes(s)
}
