import http from './http'

export type UploadTokenPayload = {
  token: string
  key: string
  upload_url: string
  domain: string
  public_url: string
  expires_in: number
}

export async function fetchUploadToken(
  type: 'image' | 'video' | 'avatar' | 'cover',
  ext?: string,
) {
  const { data } = await http.post('/media/upload-token', { type, ext })
  return data.data as UploadTokenPayload
}

/** 浏览器直传七牛表单上传 */
export async function uploadToQiniu(file: File, tokenInfo: UploadTokenPayload) {
  const fd = new FormData()
  fd.append('file', file)
  fd.append('token', tokenInfo.token)
  fd.append('key', tokenInfo.key)
  const res = await fetch(tokenInfo.upload_url, { method: 'POST', body: fd })
  if (!res.ok) {
    let detail = ''
    try {
      const j = await res.json()
      detail = j?.error || j?.message || JSON.stringify(j)
    } catch {
      detail = await res.text()
    }
    throw new Error(detail || `upload failed (${res.status})`)
  }
  return tokenInfo.key
}
