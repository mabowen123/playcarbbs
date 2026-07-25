<script setup lang="ts">
import { computed, inject } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import RichTextContent from './RichTextContent.vue'
import UserAvatar from './UserAvatar.vue'
import CommentNode from './CommentNode.vue'

const props = defineProps<{
  comment: any
  depth: number
}>()

/** 超过该深度不再增加缩进，改为扁平楼中楼 */
const MAX_INDENT = 2

const { t, locale } = useI18n()
const router = useRouter()

type TreeApi = {
  expanded: { value: Record<number, boolean> }
  childMap: { value: Record<number, any[]> }
  childLoading: { value: Record<number, boolean> }
  toggle: (id: number) => Promise<void>
  setReply: (c: { id: number; author?: { username?: string } }) => void
}

const api = inject<TreeApi>('commentTree')!

const isOpen = computed(() => !!api.expanded.value[props.comment.id])
const kids = computed(() => api.childMap.value[props.comment.id] || [])
const kidsLoading = computed(() => !!api.childLoading.value[props.comment.id])
const indent = computed(() => Math.min(props.depth, MAX_INDENT))
const isFlat = computed(() => props.depth >= MAX_INDENT)

function goUser(username?: string) {
  if (username) router.push(`/u/${encodeURIComponent(username)}`)
}


function formatTime(raw?: string) {
  if (!raw) return ''
  const d = new Date(raw)
  if (Number.isNaN(d.getTime())) return raw
  const now = Date.now()
  const diff = Math.max(0, now - d.getTime())
  const m = Math.floor(diff / 60000)
  if (m < 1) return t('post.justNow')
  if (m < 60) return t('post.minutesAgo', { n: m })
  const h = Math.floor(m / 60)
  if (h < 24) return t('post.hoursAgo', { n: h })
  const days = Math.floor(h / 24)
  if (days < 7) return t('post.daysAgo', { n: days })
  return d.toLocaleString(locale.value === 'en' ? 'en-US' : 'zh-CN', {
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}
</script>

<template>
  <li class="node" :class="{ flat: isFlat }" :style="{ '--d': indent }">
    <div class="row">
      <span v-if="isFlat" class="flat-rail" aria-hidden="true" />
      <UserAvatar
        class="av"
        :class="{ 'av-flat': isFlat }"
        :size="isFlat ? 26 : depth === 0 ? 34 : 28"
        :src="comment.author?.avatar_url"
        @click="goUser(comment.author?.username)"
      />
      <div class="body">
        <div class="meta">
          <strong class="name" @click="goUser(comment.author?.username)">
            {{ comment.author?.name || comment.author?.username }}
          </strong>
          <span class="handle" @click="goUser(comment.author?.username)">
            @{{ comment.author?.username }}
          </span>
          <span class="dot">·</span>
          <time class="time mono" :title="comment.created_at">{{ formatTime(comment.created_at) }}</time>
        </div>
        <div class="text">
          <RichTextContent :text="comment.content" />
        </div>
        <div class="actions">
          <button type="button" class="lnk" @click="api.setReply(comment)">{{ t('comment.reply') }}</button>
          <button
            v-if="(comment.replies_count || 0) > 0"
            type="button"
            class="lnk primary mono"
            @click="api.toggle(comment.id)"
          >
            {{
              isOpen
                ? t('comment.hideReplies')
                : t('comment.showReplies', { n: comment.replies_count || 0 })
            }}
          </button>
        </div>
      </div>
    </div>

    <div v-if="isOpen" class="branch" :class="{ 'branch-flat': isFlat }" v-loading="kidsLoading">
      <ul v-if="kids.length" class="thread">
        <CommentNode
          v-for="child in kids"
          :key="child.id"
          :comment="child"
          :depth="depth + 1"
        />
      </ul>
      <p v-else-if="!kidsLoading" class="branch-empty mono">—</p>
    </div>
  </li>
</template>

<style scoped>
.node {
  --d: 0;
  list-style: none;
}
.row {
  display: flex;
  gap: 10px;
  padding: 12px 14px 12px calc(14px + var(--d) * 16px);
  border-bottom: 1px solid var(--border-gray);
  transition: background 0.12s ease;
}
.row:hover {
  background: color-mix(in srgb, var(--bg-hover) 85%, transparent);
}
.node.flat > .row {
  padding-top: 10px;
  padding-bottom: 10px;
  gap: 8px;
  background: color-mix(in srgb, var(--bg-soft) 40%, var(--bg-elevated));
  border-bottom-style: dashed;
}
.flat-rail {
  width: 3px;
  flex-shrink: 0;
  align-self: stretch;
  min-height: 36px;
  margin-top: 2px;
  border-radius: 1px;
  background: var(--brand-deep);
  opacity: 0.4;
}
.av-flat {
  margin-top: 2px;
}
.av {
  background: linear-gradient(145deg, var(--brand-sub), var(--brand-deep));
  color: var(--on-brand);
  flex-shrink: 0;
  cursor: pointer;
  border-radius: var(--radius-sm) !important;
}
.body { flex: 1; min-width: 0; }
.meta {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 6px;
  margin-bottom: 4px;
}
.name {
  color: var(--color-text-main);
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}
.name:hover { color: var(--brand-deep); }
.handle {
  font-family: var(--font-mono);
  font-size: 11px;
  color: var(--color-text-mute);
  cursor: pointer;
}
.handle:hover { color: var(--garage-led); }
.dot { color: var(--color-text-mute); font-size: 11px; }
.time {
  font-size: 11px;
  color: var(--color-text-mute);
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
}
.text {
  color: var(--color-text-main);
  font-size: 14px;
  line-height: 1.55;
  white-space: pre-wrap;
  word-break: break-word;
}
.actions {
  display: flex;
  gap: 14px;
  margin-top: 6px;
}
.lnk {
  border: 0;
  background: transparent;
  padding: 0;
  cursor: pointer;
  font-size: 12px;
  color: var(--color-text-sub);
  font-weight: 600;
}
.lnk:hover,
.lnk.primary { color: var(--brand-deep); }
.lnk.mono {
  font-family: var(--font-mono);
  font-size: 11px;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}
.branch {
  position: relative;
  background: color-mix(in srgb, var(--bg-soft) 35%, var(--bg-elevated));
}
.branch:not(.branch-flat)::before {
  content: '';
  position: absolute;
  left: calc(14px + var(--d) * 16px + 16px);
  top: 0;
  bottom: 0;
  width: 2px;
  background: color-mix(in srgb, var(--brand-deep) 16%, var(--border-gray));
  pointer-events: none;
}
.branch-flat {
  background: transparent;
}
.branch-flat::before { display: none; }
.thread {
  list-style: none;
  margin: 0;
  padding: 0;
}
.branch-empty {
  margin: 0;
  padding: 8px 14px 10px 48px;
  color: var(--color-text-mute);
  font-size: 11px;
  font-family: var(--font-mono);
}
.mono {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
}
</style>
