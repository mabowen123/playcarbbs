<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import http from '../api/http'
import { useBadgeStore } from '../stores/badge'
import { useAuthStore } from '../stores/auth'
import UserAvatar from '../components/UserAvatar.vue'

const { t, locale } = useI18n()
const route = useRoute()
const router = useRouter()
const badge = useBadgeStore()
const auth = useAuthStore()

const conversations = ref<any[]>([])
const active = ref<any>(null)
const messages = ref<any[]>([])
const body = ref('')
const loading = ref(false)
const listLoading = ref(false)
const sending = ref(false)
const listEl = ref<HTMLElement | null>(null)

let convTimer: number | undefined
let msgTimer: number | undefined
let openingFromQuery = false
let lastMsgId = 0
let activeReq = 0

const myId = computed(() => auth.user?.id as number | undefined)

const peerName = computed(() => {
  const u = active.value?.other_user
  if (!u) return ''
  return u.name || u.username || ''
})
const peerHandle = computed(() => active.value?.other_user?.username || '')
const peerAvatar = computed(() => active.value?.other_user?.avatar_url || undefined)
const myAvatar = computed(() => auth.user?.avatar_url || undefined)

function isMine(m: any) {
  const sid = m?.sender?.id ?? m?.sender_id ?? m?.user_id ?? m?.user?.id
  return myId.value != null && sid != null && Number(sid) === Number(myId.value)
}


function formatTime(raw?: string) {
  if (!raw) return ''
  const d = new Date(raw)
  if (Number.isNaN(d.getTime())) return raw
  const now = new Date()
  const sameDay =
    d.getFullYear() === now.getFullYear() &&
    d.getMonth() === now.getMonth() &&
    d.getDate() === now.getDate()
  if (sameDay) {
    return d.toLocaleTimeString(locale.value === 'en' ? 'en-US' : 'zh-CN', {
      hour: '2-digit',
      minute: '2-digit',
    })
  }
  return d.toLocaleString(locale.value === 'en' ? 'en-US' : 'zh-CN', {
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}

function previewText(c: any) {
  return c.last_message?.body || c.last_body || t('messages.noPreview')
}

function goPeer() {
  if (peerHandle.value) router.push(`/u/${encodeURIComponent(peerHandle.value)}`)
}

function scrollBottom(force = false) {
  const el = listEl.value
  if (!el) return
  const nearBottom = el.scrollHeight - el.scrollTop - el.clientHeight < 80
  if (force || nearBottom) el.scrollTop = el.scrollHeight
}

async function loadConversations(silent = false) {
  if (!silent) listLoading.value = true
  try {
    const { data } = await http.get('/conversations')
    conversations.value = data.data || []
    // 若当前会话只有 id，补全 other_user
    if (active.value?.id) {
      const hit = conversations.value.find((x) => x.id === active.value.id)
      if (hit) active.value = { ...active.value, ...hit }
    }
  } finally {
    listLoading.value = false
  }
}

/** 仅拉消息，不阻塞 badge / 会话列表 */
async function fetchMessages(conversationId: number) {
  const { data } = await http.get(`/conversations/${conversationId}/messages`)
  const list = [...(data.data || [])].reverse()
  return list as any[]
}

function markReadLocal(conversationId: number) {
  const hit = conversations.value.find((x) => x.id === conversationId)
  if (hit) hit.unread_count = 0
}

/** 已读 + badge 后台跑，不挡首屏 */
function markReadBackground(conversationId: number) {
  markReadLocal(conversationId)
  http
    .post(`/conversations/${conversationId}/read`)
    .then(() => badge.poll())
    .catch(() => {})
}

async function openConversation(c: any, opts: { silent?: boolean; forceScroll?: boolean } = {}) {
  if (!c?.id) return
  const silent = !!opts.silent
  const req = ++activeReq
  active.value = c
  if (!silent) {
    loading.value = true
    // 切换会话先清空，避免闪上一通内容
    if (active.value?.id !== messages.value[0]?.conversation_id) {
      // keep previous until new arrives if same - always clear on id change
    }
  }

  try {
    if (!silent && String(route.query.c || '') !== String(c.id)) {
      // 不 await 路由，并行拉消息
      router.replace({ path: '/messages', query: { c: String(c.id) } }).catch(() => {})
    }

    const list = await fetchMessages(c.id)
    if (req !== activeReq) return // 过期请求丢弃

    const prevLast = lastMsgId
    messages.value = list
    lastMsgId = list.length ? Number(list[list.length - 1].id) : 0

    markReadBackground(c.id)

    await nextTick()
    const shouldScroll = opts.forceScroll || !silent || lastMsgId !== prevLast
    if (shouldScroll) scrollBottom(true)
  } finally {
    if (req === activeReq) loading.value = false
  }
}

async function openFromQuery() {
  const raw = route.query.c
  const id = Number(Array.isArray(raw) ? raw[0] : raw)
  if (!id || Number.isNaN(id)) return
  if (active.value?.id === id && messages.value.length) return

  openingFromQuery = true
  try {
    let conv = conversations.value.find((x) => x.id === id)
    if (!conv) {
      await loadConversations(true)
      conv = conversations.value.find((x) => x.id === id)
    }
    await openConversation(conv || { id, other_user: null }, { forceScroll: true })
  } finally {
    openingFromQuery = false
  }
}

/** 静默增量：有新消息才替换列表 */
async function pollMessages() {
  if (!active.value?.id || openingFromQuery || sending.value) return
  try {
    const list = await fetchMessages(active.value.id)
    const newLast = list.length ? Number(list[list.length - 1].id) : 0
    if (newLast !== lastMsgId || list.length !== messages.value.length) {
      const atBottom =
        !!listEl.value &&
        listEl.value.scrollHeight - listEl.value.scrollTop - listEl.value.clientHeight < 80
      messages.value = list
      lastMsgId = newLast
      markReadBackground(active.value.id)
      await nextTick()
      if (atBottom) scrollBottom(true)
    }
  } catch {
    /* ignore poll errors */
  }
}

async function send() {
  if (!active.value || !body.value.trim() || sending.value) return
  if (!myId.value) {
    await auth.fetchMe().catch(() => {})
  }
  const text = body.value.trim()
  const convId = active.value.id
  sending.value = true

  // 乐观插入，体感更快
  const tempId = `tmp-${Date.now()}`
  const optimistic = {
    id: tempId,
    conversation_id: convId,
    body: text,
    sender: {
      id: myId.value,
      username: auth.user?.username,
      name: auth.user?.name,
      avatar_url: auth.user?.avatar_url,
    },
    created_at: new Date().toISOString(),
    _optimistic: true,
  }
  messages.value = [...messages.value, optimistic]
  body.value = ''
  await nextTick()
  scrollBottom(true)

  try {
    const { data } = await http.post(`/conversations/${convId}/messages`, { body: text })
    const real = data.data
    messages.value = messages.value.map((m) => (m.id === tempId ? real : m))
    lastMsgId = Number(real?.id || lastMsgId)
    // 轻量更新会话列表时间，不全量阻塞
    const hit = conversations.value.find((x) => x.id === convId)
    if (hit) {
      hit.last_message_at = real?.created_at || new Date().toISOString()
      hit.last_body = text
      // 置顶
      conversations.value = [hit, ...conversations.value.filter((x) => x.id !== convId)]
    } else {
      loadConversations(true)
    }
  } catch (e: any) {
    messages.value = messages.value.filter((m) => m.id !== tempId)
    body.value = text
    ElMessage.error(e?.response?.data?.message || t('messages.sendFailed'))
  } finally {
    sending.value = false
  }
}

function onComposerKeydown(e: Event | KeyboardEvent) {
  const ke = e as KeyboardEvent
  if (ke.key === 'Enter' && !ke.shiftKey) {
    ke.preventDefault()
    send()
  }
}

onMounted(async () => {
  // 身份与列表并行
  await Promise.all([auth.fetchMe().catch(() => {}), loadConversations(true)])
  await openFromQuery()

  // 消息轮询更勤、会话列表更疏
  msgTimer = window.setInterval(() => {
    pollMessages()
  }, 3000)
  convTimer = window.setInterval(() => {
    if (!openingFromQuery) loadConversations(true)
  }, 15000)
})

watch(
  () => route.query.c,
  () => {
    openFromQuery()
  },
)

onUnmounted(() => {
  if (msgTimer) clearInterval(msgTimer)
  if (convTimer) clearInterval(convTimer)
})
</script>

<template>
  <div class="dm">
    <aside class="left" v-loading="listLoading && !conversations.length">
      <header class="side-head">
        <div class="side-title">
          <span class="kicker">DM</span>
          <h2>{{ t('messages.conversations') }}</h2>
        </div>
        <span class="side-count mono">{{ conversations.length }}</span>
      </header>

      <p class="side-hint">{{ t('messages.fromProfileHint') }}</p>

      <ul class="conv-list">
        <li
          v-for="c in conversations"
          :key="c.id"
          :class="{ active: active?.id === c.id, unread: !!c.unread_count }"
          @click="openConversation(c, { forceScroll: true })"
        >
          <UserAvatar :size="40" class="av" :src="c.other_user?.avatar_url" />
          <div class="meta">
            <div class="line1">
              <strong class="name">{{ c.other_user?.name || c.other_user?.username }}</strong>
              <time class="when mono">{{ formatTime(c.last_message_at || c.last_message?.created_at) }}</time>
            </div>
            <div class="line2">
              <span class="handle mono">@{{ c.other_user?.username }}</span>
              <span class="preview">{{ previewText(c) }}</span>
            </div>
          </div>
          <span v-if="c.unread_count" class="unread-pill mono">{{ c.unread_count > 99 ? '99+' : c.unread_count }}</span>
        </li>
        <li v-if="!conversations.length" class="empty-row">
          <p class="empty-title">{{ t('messages.empty') }}</p>
          <p class="empty-sub">{{ t('messages.emptyHint') }}</p>
        </li>
      </ul>
    </aside>

    <section class="right">
      <template v-if="active">
        <header class="chat-head">
          <UserAvatar :size="36" class="av click" :src="peerAvatar" @click="goPeer" />
          <div class="peer" @click="goPeer">
            <strong>{{ peerName || ('#' + active.id) }}</strong>
            <span v-if="peerHandle" class="handle mono">@{{ peerHandle }}</span>
          </div>
          <span class="head-badge mono">{{ t('messages.thread') }}</span>
        </header>

        <div ref="listEl" class="msgs" v-loading="loading">
          <template v-if="messages.length">
            <div
              v-for="m in messages"
              :key="m.id"
              class="m"
              :class="{ mine: isMine(m), peer: !isMine(m), optimistic: m._optimistic }"
            >
              <UserAvatar
                v-if="!isMine(m)"
                :size="32"
                class="msg-av"
                :src="m.sender?.avatar_url || peerAvatar"
              />

              <div class="bubble-wrap">
                <div class="who mono">
                  {{ isMine(m) ? t('messages.you') : ('@' + (m.sender?.username || peerHandle || '—')) }}
                </div>
                <div class="bubble">{{ m.body }}</div>
                <time class="msg-time mono">
                  {{ formatTime(m.created_at) }}
                  <span v-if="m._optimistic" class="sending">· {{ t('messages.sending') }}</span>
                </time>
              </div>

              <UserAvatar
                v-if="isMine(m)"
                :size="32"
                class="msg-av mine-av"
                :src="m.sender?.avatar_url || myAvatar"
              />
            </div>
          </template>
          <div v-else-if="!loading" class="msgs-empty mono">{{ t('messages.threadEmpty') }}</div>
        </div>

        <div class="send">
          <el-input
            v-model="body"
            type="textarea"
            :rows="2"
            resize="none"
            maxlength="2000"
            :placeholder="t('messages.input')"
            @keydown="onComposerKeydown"
          />
          <div class="send-bar">
            <span class="send-hint mono">{{ t('messages.enterSend') }}</span>
            <el-button type="primary" :loading="sending" :disabled="!body.trim()" @click="send">
              {{ t('messages.send') }}
            </el-button>
          </div>
        </div>
      </template>

      <div v-else class="idle">
        <div class="idle-card">
          <span class="kicker">INBOX</span>
          <h3>{{ t('messages.select') }}</h3>
          <p>{{ t('messages.selectHint') }}</p>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.dm {
  display: grid;
  grid-template-columns: 300px 1fr;
  height: calc(100vh - 52px);
  min-height: 480px;
  border-bottom: 1px solid var(--border-gray);
  background: var(--bg-elevated);
  overflow: hidden;
}

.left {
  display: flex;
  flex-direction: column;
  min-width: 0;
  border-right: 1px solid var(--border-gray);
  background: var(--bg-card);
}
.side-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 8px;
  padding: 12px 12px 10px;
  border-bottom: 1px solid var(--border-gray);
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
}
.side-title { min-width: 0; }
.kicker {
  display: block;
  font-family: var(--font-mono);
  font-size: 10px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: var(--color-text-mute);
  margin-bottom: 2px;
}
.side-title h2 {
  margin: 0;
  font-family: var(--font-display);
  font-size: 16px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--color-text-main);
}
.side-count {
  font-size: 12px;
  color: var(--color-text-mute);
  padding-bottom: 2px;
}
.side-hint {
  margin: 0;
  padding: 8px 12px;
  font-size: 11px;
  line-height: 1.45;
  color: var(--color-text-mute);
  font-family: var(--font-mono);
  border-bottom: 1px solid var(--border-gray);
  background: var(--bg-soft);
}
.conv-list {
  flex: 1;
  overflow: auto;
  margin: 0;
  padding: 0;
  list-style: none;
}
.conv-list li {
  display: flex;
  gap: 10px;
  align-items: center;
  padding: 12px;
  cursor: pointer;
  border-bottom: 1px solid var(--border-gray);
  transition: background 0.12s ease;
}
.conv-list li:hover { background: var(--bg-hover); }
.conv-list li.active {
  background: var(--bg-tint);
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
}
.conv-list li.unread .name { font-weight: 800; }
.av {
  background: linear-gradient(145deg, var(--brand-sub), var(--brand-deep));
  color: var(--on-brand);
  flex-shrink: 0;
  border-radius: var(--radius-sm) !important;
}
.av.click { cursor: pointer; }
.meta { min-width: 0; flex: 1; }
.line1,
.line2 {
  display: flex;
  align-items: baseline;
  gap: 8px;
  min-width: 0;
}
.line1 { margin-bottom: 3px; }
.name {
  font-size: 13px;
  color: var(--color-text-main);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.when {
  margin-left: auto;
  font-size: 10px;
  color: var(--color-text-mute);
  flex-shrink: 0;
}
.handle {
  font-size: 10px;
  color: var(--color-text-mute);
  flex-shrink: 0;
}
.preview {
  font-size: 12px;
  color: var(--color-text-sub);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  min-width: 0;
}
.unread-pill {
  flex-shrink: 0;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: var(--radius-xs);
  background: var(--brand-deep);
  color: var(--on-brand);
  font-size: 10px;
  font-weight: 700;
  display: inline-grid;
  place-items: center;
}
.empty-row {
  display: block !important;
  cursor: default !important;
  padding: 28px 16px !important;
  text-align: center;
  border-bottom: 0 !important;
}
.empty-row:hover { background: transparent !important; }
.empty-title {
  margin: 0 0 6px;
  font-family: var(--font-display);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  font-size: 13px;
}
.empty-sub {
  margin: 0;
  font-size: 12px;
  color: var(--color-text-mute);
  font-family: var(--font-mono);
  line-height: 1.5;
}

.right {
  display: flex;
  flex-direction: column;
  min-width: 0;
  background: var(--bg-elevated);
}
.chat-head {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border-bottom: 1px solid var(--border-gray);
  background: var(--bg-card);
}
.peer {
  min-width: 0;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 2px;
  flex: 1;
}
.peer strong {
  font-size: 14px;
  color: var(--color-text-main);
}
.peer .handle { font-size: 11px; }
.peer:hover strong { color: var(--brand-deep); }
.head-badge {
  font-size: 10px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--color-text-mute);
  border: 1px solid var(--border-gray);
  padding: 3px 6px;
  border-radius: var(--radius-xs);
  background: var(--bg-soft);
}

.msgs {
  flex: 1;
  overflow: auto;
  padding: 14px 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  background:
    linear-gradient(180deg, var(--bg-page) 0%, color-mix(in srgb, var(--bg-soft) 80%, var(--bg-page)) 100%);
  min-height: 0;
}
.msgs-empty {
  margin: auto;
  color: var(--color-text-mute);
  font-size: 12px;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

/* —— 消息行：自己 / 对方 —— */
.m {
  display: flex;
  align-items: flex-end;
  gap: 8px;
  max-width: 100%;
}
.m.peer { justify-content: flex-start; }
.m.mine { justify-content: flex-end; }
.msg-av {
  flex-shrink: 0;
  border-radius: var(--radius-sm) !important;
  background: linear-gradient(145deg, var(--brand-sub), var(--brand-deep));
  color: var(--on-brand);
  margin-bottom: 16px;
}
.bubble-wrap {
  max-width: min(68%, 440px);
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}
.m.mine .bubble-wrap { align-items: flex-end; }
.m.peer .bubble-wrap { align-items: flex-start; }

.who {
  font-size: 10px;
  letter-spacing: 0.04em;
  color: var(--color-text-mute);
  padding: 0 2px;
}
.m.mine .who { color: color-mix(in srgb, var(--brand-deep) 70%, var(--color-text-mute)); }

.bubble {
  padding: 9px 12px;
  border-radius: var(--radius-sm);
  font-size: 13px;
  line-height: 1.55;
  white-space: pre-wrap;
  word-break: break-word;
  position: relative;
}
/* 对方：铝灰面板 + 左侧 rail */
.m.peer .bubble {
  background: var(--bg-elevated);
  border: 1px solid var(--border-gray);
  color: var(--color-text-main);
  box-shadow: inset var(--rail-w) 0 0 var(--border-strong);
}
/* 自己：卡钳橙 + 右侧 rail 感 */
.m.mine .bubble {
  background: linear-gradient(145deg, var(--brand-main), var(--brand-deep));
  border: 1px solid var(--brand-deep);
  color: var(--on-brand);
  box-shadow: inset calc(-1 * var(--rail-w)) 0 0 rgba(255, 255, 255, 0.25);
}
.m.optimistic .bubble { opacity: 0.72; }

.msg-time {
  font-size: 10px;
  color: var(--color-text-mute);
  padding: 0 2px;
}
.sending { opacity: 0.75; }

.send {
  border-top: 1px solid var(--border-gray);
  background: var(--bg-card);
  padding: 10px 12px 12px;
}
.send :deep(.el-textarea__inner) {
  border-radius: var(--radius-sm) !important;
  box-shadow: 0 0 0 1px var(--border-gray) inset !important;
  background: var(--bg-elevated);
  font-size: 13px;
  line-height: 1.5;
}
.send-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: 8px;
}
.send-hint {
  font-size: 10px;
  color: var(--color-text-mute);
  letter-spacing: 0.04em;
}

.idle {
  flex: 1;
  display: grid;
  place-items: center;
  background: linear-gradient(180deg, var(--bg-page), var(--bg-soft));
  padding: 24px;
}
.idle-card {
  width: min(360px, 100%);
  padding: 20px 18px;
  border: 1px solid var(--border-gray);
  border-radius: var(--radius-sm);
  background: var(--bg-elevated);
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
}
.idle-card h3 {
  margin: 6px 0 8px;
  font-family: var(--font-display);
  font-size: 18px;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}
.idle-card p {
  margin: 0;
  font-size: 13px;
  color: var(--color-text-sub);
  line-height: 1.55;
}

.mono {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
}

@media (max-width: 860px) {
  .dm {
    grid-template-columns: 1fr;
    height: auto;
    min-height: 70vh;
  }
  .left { max-height: 38vh; }
  .right { min-height: 52vh; }
  .bubble-wrap { max-width: 78%; }
}
</style>
