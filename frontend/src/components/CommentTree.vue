<script setup lang="ts">
import { computed, onMounted, provide, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import http from '../api/http'
import { requireAuth } from '../utils/requireAuth'
import { useAuthStore } from '../stores/auth'
import CommentNode from './CommentNode.vue'

const props = withDefaults(
  defineProps<{
    postId: number | string
    showComposer?: boolean
  }>(),
  {
    showComposer: true,
  },
)

const { t } = useI18n()
const router = useRouter()
const auth = useAuthStore()

const comments = ref<any[]>([])
const content = ref('')
const replyTo = ref<{ id: number; username: string } | null>(null)
const loading = ref(false)
const submitting = ref(false)

/** 共享：子节点懒加载缓存 */
const childMap = ref<Record<number, any[]>>({})
const childLoading = ref<Record<number, boolean>>({})
const expanded = ref<Record<number, boolean>>({})

async function fetchComments(parent?: number | null) {
  const params: Record<string, number> = {}
  if (parent != null) params.parent_id = parent
  const { data } = await http.get(`/posts/${props.postId}/comments`, { params })
  return (data.data || []) as any[]
}

async function load() {
  loading.value = true
  try {
    comments.value = await fetchComments(null)
  } finally {
    loading.value = false
  }
}

async function ensureChildren(id: number) {
  if (childMap.value[id]) return
  childLoading.value[id] = true
  try {
    childMap.value[id] = await fetchComments(id)
  } catch {
    ElMessage.error(t('comment.loadRepliesFailed'))
    expanded.value[id] = false
  } finally {
    childLoading.value[id] = false
  }
}

async function toggle(id: number) {
  if (expanded.value[id]) {
    expanded.value[id] = false
    return
  }
  expanded.value[id] = true
  await ensureChildren(id)
}

function bumpRepliesCount(id: number) {
  const visit = (list: any[]): boolean => {
    for (const c of list) {
      if (c.id === id) {
        c.replies_count = (c.replies_count || 0) + 1
        return true
      }
    }
    return false
  }
  if (visit(comments.value)) return
  for (const kids of Object.values(childMap.value)) {
    if (visit(kids as any[])) return
  }
}

function setReply(c: { id: number; author?: { username?: string } }) {
  if (!requireAuth(router)) return
  replyTo.value = {
    id: c.id,
    username: c.author?.username || String(c.id),
  }
  document.querySelector('.ct-composer textarea')?.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

function cancelReply() {
  replyTo.value = null
}

async function submit() {
  if (!requireAuth(router)) return
  if (!content.value.trim() || submitting.value) return
  const parent_id = replyTo.value?.id ?? null
  submitting.value = true
  try {
    await http.post(`/posts/${props.postId}/comments`, {
      content: content.value.trim(),
      parent_id,
    })
    const replied = replyTo.value
    content.value = ''
    replyTo.value = null
    ElMessage.success(t('comment.success'))
    if (replied) {
      delete childMap.value[replied.id]
      expanded.value[replied.id] = true
      await ensureChildren(replied.id)
      bumpRepliesCount(replied.id)
    } else {
      await load()
    }
  } catch (e: any) {
    ElMessage.error(e.response?.data?.message || t('comment.failed'))
  } finally {
    submitting.value = false
  }
}

const countLabel = computed(() => comments.value.length)

provide('commentTree', {
  expanded,
  childMap,
  childLoading,
  toggle,
  setReply,
})

onMounted(load)
watch(
  () => props.postId,
  () => {
    childMap.value = {}
    expanded.value = {}
    replyTo.value = null
    load()
  },
)
</script>

<template>
  <div class="ct" v-loading="loading">
    <div v-if="props.showComposer" class="ct-composer">
      <div class="ct-head">
        <span class="ct-title">{{ t('comment.title') }}</span>
        <span v-if="countLabel" class="ct-count mono">{{ countLabel }}</span>
      </div>

      <div v-if="replyTo" class="reply-chip">
        <span class="reply-kicker">{{ t('comment.reply') }}</span>
        <span class="reply-user">@{{ replyTo.username }}</span>
        <button type="button" class="reply-x" :aria-label="t('comment.cancelReply')" @click="cancelReply">×</button>
      </div>

      <el-input
        v-model="content"
        type="textarea"
        :rows="3"
        maxlength="2000"
        show-word-limit
        :placeholder="
          replyTo
            ? t('comment.replyPlaceholder', { id: '@' + replyTo.username })
            : t('comment.placeholder')
        "
        @focus="() => { if (!auth.token) requireAuth(router) }"
      />
      <div class="bar">
        <el-button v-if="replyTo" size="small" @click="cancelReply">{{ t('comment.cancelReply') }}</el-button>
        <el-button
          type="primary"
          size="small"
          :loading="submitting"
          :disabled="!content.trim()"
          @click="submit"
        >
          {{ t('comment.send') }}
        </el-button>
      </div>
      <p v-if="!auth.token" class="hint">{{ t('guest.commentHint') }}</p>
    </div>

    <el-empty
      v-if="!loading && !comments.length"
      :image-size="64"
      :description="t('comment.empty')"
      class="empty-box"
    />

    <ul v-else class="thread root-thread">
      <CommentNode
        v-for="c in comments"
        :key="c.id"
        :comment="c"
        :depth="0"
      />
    </ul>
  </div>
</template>

<style scoped>
.ct {
  margin-top: 0;
  border-top: 1px solid var(--border-gray);
  background: var(--bg-elevated);
}
.ct-composer {
  padding: 12px 14px 14px;
  border-bottom: 1px solid var(--border-gray);
  background: var(--bg-card);
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
}
.ct-head {
  display: flex;
  align-items: baseline;
  gap: 10px;
  margin-bottom: 10px;
}
.ct-title {
  font-family: var(--font-display);
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  font-size: 13px;
  color: var(--color-text-main);
}
.ct-count {
  font-size: 11px;
  color: var(--color-text-mute);
}
.reply-chip {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 8px;
  padding: 4px 8px 4px 6px;
  border: 1px solid var(--border-tint);
  background: var(--bg-tint);
  border-radius: var(--radius-xs);
  font-size: 12px;
}
.reply-kicker {
  font-family: var(--font-mono);
  font-size: 10px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--brand-deep);
  padding: 1px 5px;
  border: 1px solid var(--border-tint);
  border-radius: var(--radius-xs);
  background: var(--bg-elevated);
}
.reply-user {
  color: var(--garage-led);
  font-weight: 600;
  font-family: var(--font-mono);
  font-size: 12px;
}
.reply-x {
  border: 0;
  background: transparent;
  color: var(--color-text-mute);
  cursor: pointer;
  font-size: 16px;
  line-height: 1;
  padding: 0 2px;
}
.reply-x:hover { color: var(--brand-deep); }
.bar {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 8px;
}
.hint {
  margin: 8px 0 0;
  font-size: 12px;
  color: var(--color-text-mute);
  font-family: var(--font-mono);
}
.empty-box { padding: 20px 12px 32px; }
.thread {
  list-style: none;
  margin: 0;
  padding: 0;
}
.mono {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
}
</style>
