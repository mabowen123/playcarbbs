<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import http from '../api/http'
import UserAvatar from '../components/UserAvatar.vue'
import { useBadgeStore } from '../stores/badge'
import { formatRelativeTime } from '../utils/relativeTime'

const { t } = useI18n()
const router = useRouter()
const badge = useBadgeStore()
const list = ref<any[]>([])
const loading = ref(false)

function openItem(n: any) {
  const d = n.data || {}
  if (d.entity_type === 'post' && d.entity_id) {
    router.push(`/posts/${d.entity_id}`)
    return
  }
  if (d.entity_type === 'comment' && d.entity_id) {
    // 评论通知：若有 post 上下文更好；先回发起人主页
    if (d.post_id) {
      router.push(`/posts/${d.post_id}`)
      return
    }
  }
  if (d.actor_username) {
    router.push(`/u/${encodeURIComponent(d.actor_username)}`)
  }
}

function displayMessage(n: any) {
  return n.data?.message || n.type || t('notifications.empty')
}

onMounted(async () => {
  loading.value = true
  try {
    const { data } = await http.get('/notifications')
    list.value = data.data || []
    await http.post('/notifications/read', {})
    badge.notifCount = 0
    await badge.poll()
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="notif" v-loading="loading">
    <div class="head">{{ t('notifications.title') }}</div>
    <el-empty v-if="!list.length" :description="t('notifications.empty')" />
    <ul v-else class="list">
      <li
        v-for="n in list"
        :key="n.id"
        :class="{ unread: !n.read_at }"
        @click="openItem(n)"
      >
        <UserAvatar :size="40" class="av" :src="n.data?.actor_avatar_url" />
        <div class="body">
          <p class="msg">{{ displayMessage(n) }}</p>
          <span class="time">{{ formatRelativeTime(n.created_at, t) }}</span>
        </div>
        <span v-if="!n.read_at" class="dot" />
      </li>
    </ul>
  </div>
</template>

<style scoped>
.notif {
  background: var(--bg-elevated);
  min-height: 200px;
  padding-bottom: 72px;
}
.head {
  padding: 12px 14px;
  border-bottom: 1px solid var(--border-gray);
  font-family: var(--font-display);
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  font-size: 15px;
  color: var(--color-text-main);
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
}
.list { margin: 0; padding: 0; }
.list li {
  display: flex;
  gap: 12px;
  align-items: flex-start;
  padding: 12px 14px 12px 16px;
  border-bottom: 1px solid var(--border-gray);
  list-style: none;
  cursor: pointer;
  position: relative;
  transition: background 0.12s ease;
}
.list li:hover { background: var(--bg-hover); }
.list li.unread {
  background: var(--bg-tint);
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
}
.av {
  background: linear-gradient(135deg, var(--brand-sub), var(--brand-deep));
  color: var(--on-brand);
  flex-shrink: 0;
}
.body { flex: 1; min-width: 0; }
.msg {
  margin: 0;
  color: var(--color-text-main);
  font-size: 13px;
  line-height: 1.5;
}
.time {
  font-family: var(--font-mono);
  font-size: 11px;
  color: var(--color-text-mute);
  margin-top: 4px;
  display: inline-block;
  letter-spacing: 0.02em;
}
.dot {
  width: 6px;
  height: 6px;
  border-radius: var(--radius-xs);
  background: var(--brand-deep);
  margin-top: 8px;
  flex-shrink: 0;
}
</style>
