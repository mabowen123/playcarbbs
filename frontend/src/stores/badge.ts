import { defineStore } from 'pinia'
import { ref } from 'vue'
import http from '../api/http'
import { useAuthStore } from './auth'

export const useBadgeStore = defineStore('badge', () => {
  const notifCount = ref(0)
  const msgCount = ref(0)
  let timer: number | undefined

  async function poll() {
    const auth = useAuthStore()
    if (!auth.token) return
    try {
      const [n, m] = await Promise.all([
        http.get('/notifications/unread-count'),
        http.get('/messages/unread-count'),
      ])
      notifCount.value = n.data.data.count
      msgCount.value = m.data.data.count
    } catch {
      /* ignore */
    }
  }

  function start() {
    stop()
    poll()
    timer = window.setInterval(poll, 20000)
  }

  function stop() {
    if (timer) window.clearInterval(timer)
  }

  return { notifCount, msgCount, poll, start, stop }
})
