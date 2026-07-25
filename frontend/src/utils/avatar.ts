/** 默认用户头像（无自定义图时统一使用） */
export const DEFAULT_AVATAR_URL = '/images/default-avatar.svg'

/** 解析展示用头像 URL：空值回退默认图 */
export function resolveAvatarUrl(url?: string | null): string {
  const v = typeof url === 'string' ? url.trim() : ''
  return v || DEFAULT_AVATAR_URL
}
