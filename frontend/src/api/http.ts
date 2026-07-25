import axios, { type AxiosError, type AxiosResponse } from 'axios'

/** 后端统一信封 */
export type ApiEnvelope<T = unknown> = {
  code: number
  data: T
  msg: string
  meta?: Record<string, unknown>
  links?: Record<string, unknown>
}

const http = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api/v1',
  timeout: 15000,
})

http.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

let loggingOut = false
function unauthorizedRedirect() {
  if (loggingOut) return
  loggingOut = true
  localStorage.removeItem('token')
  // 避免并发 401 连跳；下一事件循环再允许
  setTimeout(() => {
    loggingOut = false
  }, 1500)
  if (!location.pathname.includes('/login')) {
    location.href = '/login'
  }
}

http.interceptors.response.use(
  (r: AxiosResponse) => {
    const body = r.data
    // 非统一格式（如七牛等外部）直接放行
    if (!body || typeof body !== 'object' || !('code' in body)) {
      return r
    }
    const env = body as ApiEnvelope
    if (env.code === 0) {
      return r
    }
    // 仅当确实带了 token 且业务码 401 时清会话，避免误杀游客请求
    if ((env.code === 401 || r.status === 401) && localStorage.getItem('token')) {
      unauthorizedRedirect()
    }
    const err = new Error(env.msg || '请求失败') as Error & {
      response?: AxiosResponse
      isApiError?: boolean
      api?: ApiEnvelope
    }
    err.isApiError = true
    err.api = env
    err.response = {
      ...r,
      data: {
        ...env,
        message: env.msg,
        errors: (env.data as any)?.errors,
      },
      status: env.code >= 100 && env.code < 600 ? env.code : r.status,
    }
    return Promise.reject(err)
  },
  (err: AxiosError<any>) => {
    const status = err.response?.status
    const body = err.response?.data
    if ((status === 401 || body?.code === 401) && localStorage.getItem('token')) {
      unauthorizedRedirect()
    }
    if (body && typeof body === 'object' && body.msg && !body.message) {
      body.message = body.msg
    }
    if (body && typeof body === 'object' && body.data?.errors && !body.errors) {
      body.errors = body.data.errors
    }
    return Promise.reject(err)
  },
)

export default http

/** 从错误对象取可读文案 */
export function apiErrorMessage(e: unknown, fallback = '请求失败'): string {
  const any = e as any
  const errs = any?.response?.data?.errors || any?.api?.data?.errors
  if (errs && typeof errs === 'object') {
    const flat = Object.values(errs).flat() as string[]
    if (flat.length) return flat.join('；')
  }
  return any?.api?.msg || any?.response?.data?.msg || any?.response?.data?.message || any?.message || fallback
}
