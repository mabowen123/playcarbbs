import { defineStore } from 'pinia'
import { ref } from 'vue'
import http from '../api/http'

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem('token'))
  const user = ref<any>(null)

  async function login(login: string, password: string) {
    const { data } = await http.post('/auth/login', { login, password })
    token.value = data.data.token
    user.value = data.data.user
    localStorage.setItem('token', token.value!)
  }

  async function sendRegisterCode(email: string) {
    const { data } = await http.post('/auth/register/send-code', { email })
    return data.data as { cooldown: number; expires_in: number }
  }

  async function sendPasswordResetCode(email: string) {
    const { data } = await http.post('/auth/password/forgot', { email })
    return data.data as { cooldown: number; expires_in: number }
  }

  async function resetPassword(payload: {
    email: string
    email_code: string
    password: string
    password_confirmation: string
  }) {
    const { data } = await http.post('/auth/password/reset', payload)
    return data
  }

  async function register(payload: Record<string, string | boolean | number>) {
    const { data } = await http.post('/auth/register', payload)
    token.value = data.data.token
    user.value = data.data.user
    localStorage.setItem('token', token.value!)
  }

  async function fetchMe() {
    if (!token.value) return
    const { data } = await http.get('/auth/me')
    user.value = data.data
  }

  function logout() {
    token.value = null
    user.value = null
    localStorage.removeItem('token')
  }

  return { token, user, login, sendRegisterCode, sendPasswordResetCode, resetPassword, register, fetchMe, logout }
})
