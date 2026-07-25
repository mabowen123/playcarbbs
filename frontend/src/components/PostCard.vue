<script setup lang="ts">
import { computed, defineComponent, h, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { ChatDotRound, RefreshRight } from '@element-plus/icons-vue'
import http from '../api/http'
import { requireAuth } from '../utils/requireAuth'
import { useAuthStore } from '../stores/auth'
import RichTextContent from './RichTextContent.vue'
import UserAvatar from './UserAvatar.vue'

/** 大拇指点赞：空心 / 实心（Material 风格 path，适配 el-icon） */
function thumbSvg(pathD: string, name: string) {
  return defineComponent({
    name,
    render() {
      return h(
        'svg',
        {
          xmlns: 'http://www.w3.org/2000/svg',
          viewBox: '0 0 24 24',
          width: '1em',
          height: '1em',
        },
        [h('path', { fill: 'currentColor', d: pathD })],
      )
    },
  })
}

// 空心拇指
const ThumbUp = thumbSvg(
  'M9 21h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2zM9 9l4.34-4.34L12 10h9v2l-3 7H9V9zM1 9h4v12H1z',
  'ThumbUp',
)
// 实心拇指
const ThumbUpFilled = thumbSvg(
  'M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.59 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-1.91z',
  'ThumbUpFilled',
)

const props = defineProps<{ post: any }>()
const emit = defineEmits(['refresh'])
const router = useRouter()
const { t } = useI18n()
const auth = useAuthStore()
const busy = ref(false)
const quoteOpen = ref(false)
const quoteContent = ref('')
const quoting = ref(false)

const author = computed(() => props.post.author || props.post.user || {})
const isOwnPost = computed(() => {
  const uid = auth.user?.id
  const aid = author.value?.id
  // 必须双方 id 都有值再比较，避免 username/id 缺失时 undefined === undefined 误判为「自己的帖」
  return uid != null && aid != null && Number(uid) === Number(aid)
})
const timeText = computed(() => {
  const raw = props.post.created_at
  if (!raw) return ''
  const d = new Date(raw)
  if (Number.isNaN(d.getTime())) return String(raw)
  const diff = Date.now() - d.getTime()
  const m = Math.floor(diff / 60000)
  if (m < 1) return t('post.justNow')
  if (m < 60) return t('post.minutesAgo', { n: m })
  const h = Math.floor(m / 60)
  if (h < 24) return t('post.hoursAgo', { n: h })
  const day = Math.floor(h / 24)
  if (day < 7) return t('post.daysAgo', { n: day })
  return `${d.getMonth() + 1}-${d.getDate()} ${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`
})

const imageItems = computed(() =>
  (props.post.images || []).filter(
    (i: any) => (i.media_type || 'image') !== 'video' && !/\.(mp4|webm|mov)(\?|$)/i.test(i.url || ''),
  ),
)
const videoItems = computed(() =>
  (props.post.images || []).filter(
    (i: any) => i.media_type === 'video' || /\.(mp4|webm|mov)(\?|$)/i.test(i.url || ''),
  ),
)
const imgClass = computed(() => {
  const n = imageItems.value.length
  if (n <= 1) return 'one'
  if (n === 2 || n === 4) return 'two'
  return 'three'
})

function splitMedia(images: any[] | undefined | null) {
  const list = images || []
  const imgs = list.filter(
    (i: any) => (i.media_type || 'image') !== 'video' && !/\.(mp4|webm|mov)(\?|$)/i.test(i.url || ''),
  )
  const videos = list.filter(
    (i: any) => i.media_type === 'video' || /\.(mp4|webm|mov)(\?|$)/i.test(i.url || ''),
  )
  return { imgs, videos }
}

function mediaGridClass(n: number) {
  if (n <= 1) return 'one'
  if (n === 2 || n === 4) return 'two'
  return 'three'
}

const repostMedia = computed(() => splitMedia(props.post.repost_of?.images))
const repostImgClass = computed(() => mediaGridClass(repostMedia.value.imgs.length))

async function like() {
  if (!requireAuth(router)) return
  if (isOwnPost.value) {
    ElMessage.warning(t('post.cannotLikeSelf'))
    return
  }
  busy.value = true
  try {
    if (props.post.liked_by_me) {
      await http.delete(`/posts/${props.post.id}/like`)
      props.post.liked_by_me = false
      props.post.likes_count = Math.max(0, (props.post.likes_count || 1) - 1)
    } else {
      await http.post(`/posts/${props.post.id}/like`)
      props.post.liked_by_me = true
      props.post.likes_count = (props.post.likes_count || 0) + 1
    }
  } catch (e: any) {
    ElMessage.error(e?.response?.data?.message || t('post.actionFailed'))
  } finally {
    busy.value = false
  }
}

function goComment() {
  router.push(`/posts/${props.post.id}`)
}

function goRepostOf() {
  const id = props.post.repost_of?.id
  if (id != null) router.push(`/posts/${id}`)
}

async function repost() {
  if (!requireAuth(router)) return
  try {
    await http.post(`/posts/${props.post.id}/repost`)
    ElMessage.success(t('post.reposted'))
    emit('refresh')
  } catch {
    ElMessage.error(t('post.repostFailed'))
  }
}

function openQuote() {
  if (!requireAuth(router)) return
  quoteContent.value = ''
  quoteOpen.value = true
}

async function submitQuote() {
  if (!quoteContent.value.trim()) return
  quoting.value = true
  try {
    await http.post(`/posts/${props.post.id}/quote`, { content: quoteContent.value.trim() })
    ElMessage.success(t('post.quoted'))
    quoteOpen.value = false
    emit('refresh')
  } catch (e: any) {
    ElMessage.error(e?.response?.data?.message || t('post.quoteFailed'))
  } finally {
    quoting.value = false
  }
}
</script>

<template>
  <el-card class="post-card pit-rail" shadow="never" @click="router.push(`/posts/${post.id}`)">
    <div class="row">
      <UserAvatar
        :size="42"
        class="av"
        :src="author.avatar_url"
        @click.stop="router.push(`/u/${author.username}`)"
      />
      <div class="body">
        <div class="head">
          <div class="who" @click.stop="router.push(`/u/${author.username}`)">
            <strong>{{ author.name || author.username }}</strong>
            <span class="muted">@{{ author.username }} · {{ timeText }}</span>
          </div>
        </div>

        <div v-if="post.content" class="content">
          <RichTextContent
            :text="post.content"
            :topic-slug-by-name="Object.fromEntries((post.topics || []).map((x: any) => [x.name, x.slug]))"
          />
        </div>

        <div v-if="imageItems.length || videoItems.length" class="media" @click.stop>
          <div v-if="imageItems.length" class="imgs" :class="imgClass">
            <el-image
              v-for="img in imageItems"
              :key="img.id || img.url"
              :src="img.url"
              :preview-src-list="imageItems.map((i: any) => i.url)"
              fit="cover"
              lazy
            />
          </div>
          <div v-for="v in videoItems" :key="v.id || v.url" class="video-wrap">
            <video :src="v.url" controls playsinline preload="metadata" />
          </div>
        </div>

        <div
          v-if="post.repost_of"
          class="quote"
          role="link"
          tabindex="0"
          @click.stop="goRepostOf"
          @keydown.enter.prevent="goRepostOf"
        >
          <div
            class="muted quote-author"
            @click.stop="router.push(`/u/${post.repost_of.author?.username || post.repost_of.user?.username}`)"
          >
            @{{ post.repost_of.author?.username || post.repost_of.user?.username }}
          </div>
          <div v-if="post.repost_of.content" class="quote-text">
            <RichTextContent
              :text="post.repost_of.content"
              :topic-slug-by-name="Object.fromEntries((post.repost_of.topics || []).map((x: any) => [x.name, x.slug]))"
            />
          </div>
          <div
            v-if="repostMedia.imgs.length || repostMedia.videos.length"
            class="media quote-media"
          >
            <div v-if="repostMedia.imgs.length" class="imgs" :class="repostImgClass">
              <el-image
                v-for="img in repostMedia.imgs"
                :key="img.id || img.url"
                :src="img.url"
                fit="cover"
                lazy
              />
            </div>
            <div v-for="v in repostMedia.videos" :key="v.id || v.url" class="video-wrap" @click.stop>
              <video :src="v.url" controls playsinline preload="metadata" />
            </div>
          </div>
        </div>

        <div v-if="post.topics?.length" class="topics" @click.stop>
          <button
            v-for="topic in post.topics"
            :key="topic.id"
            type="button"
            class="chip-spec tag"
            @click="router.push(`/topics/${encodeURIComponent(topic.slug)}`)"
          >#{{ topic.name }}#</button>
        </div>

        <div class="actions" @click.stop>
          <el-button text :icon="ChatDotRound" @click="goComment">
            <span class="count-num">{{ post.comments_count || 0 }}</span>
          </el-button>
          <el-button text :icon="RefreshRight" @click="repost">
            <span class="count-num">{{ post.reposts_count || 0 }}</span>
          </el-button>
          <el-button text @click="openQuote">{{ t('post.quote') }}</el-button>
          <el-button
            text
            :icon="post.liked_by_me ? ThumbUpFilled : ThumbUp"
            :class="{ liked: post.liked_by_me }"
            :disabled="busy || isOwnPost"
            @click="like"
          >
            <span class="count-num">{{ post.likes_count || 0 }}</span>
          </el-button>
        </div>
      </div>
    </div>

    <el-dialog v-model="quoteOpen" :title="t('post.quoteTitle')" width="480px" @click.stop>
      <el-input
        v-model="quoteContent"
        type="textarea"
        :rows="4"
        maxlength="2000"
        show-word-limit
        :placeholder="t('post.quotePlaceholder')"
      />
      <template #footer>
        <el-button @click="quoteOpen = false">{{ t('common.cancel') }}</el-button>
        <el-button type="primary" :loading="quoting" @click="submitQuote">{{ t('post.quoteSubmit') }}</el-button>
      </template>
    </el-dialog>
  </el-card>
</template>

<style scoped>
.post-card {
  border: none !important;
  border-radius: 0 !important;
  padding: 12px 14px 8px 16px;
  border-bottom: 1px solid var(--border-gray);
  background: var(--bg-elevated);
  color: var(--color-text-main);
  transition: background 0.12s ease;
}
.post-card:hover {
  background: color-mix(in srgb, var(--bg-elevated) 88%, var(--bg-soft));
}
.post-card:hover.pit-rail::before,
.post-card:hover::before {
  background: var(--brand-deep);
}
.post-card :deep(.el-card__body) {
  padding: 0;
}
.row { display: flex; gap: 12px; align-items: flex-start; }
.av {
  background: linear-gradient(135deg, var(--brand-sub), var(--brand-deep));
  color: var(--on-brand);
  flex-shrink: 0;
  cursor: pointer;
}
.body { min-width: 0; flex: 1; }
.head { margin-bottom: 4px; }
.who { cursor: pointer; display: flex; flex-direction: column; gap: 2px; }
.who strong { color: var(--color-text-main); font-size: 14px; font-weight: 700; }
.muted { font-family: var(--font-mono); font-size: 11px !important; letter-spacing: 0.02em; }
.muted { color: var(--color-text-sub); font-size: 13px; }
.content {
  margin: 6px 0 10px;
  font-size: 15px;
  line-height: 1.55;
  white-space: pre-wrap;
  word-break: break-word;
  color: var(--color-text-main);
}
.media { margin-bottom: 10px; }
.imgs {
  display: grid;
  gap: 4px;
  border-radius: var(--radius-md);
  overflow: hidden;
}
.imgs.one { grid-template-columns: 1fr; }
.imgs.two { grid-template-columns: 1fr 1fr; }
.imgs.three { grid-template-columns: 1fr 1fr 1fr; }
.imgs :deep(.el-image) {
  width: 100%;
  aspect-ratio: 1;
  background: var(--bg-soft);
}
.imgs.one :deep(.el-image) { aspect-ratio: 16/10; max-height: 420px; }
.video-wrap {
  background: #000;
  border-radius: var(--radius-md);
  overflow: hidden;
  margin-top: 6px;
}
.video-wrap video {
  width: 100%;
  max-height: 420px;
  display: block;
  background: #000;
}
.quote {
  cursor: pointer;
  margin: 8px 0 10px;
  padding: 10px 12px;
  border-radius: var(--radius-md);
  background: var(--bg-soft);
  border: 1px solid var(--border-gray);
  transition: background 0.15s ease;
}
.quote:hover {
  background: var(--bg-hover);
}
.quote-author { cursor: pointer; }
.quote-author:hover { text-decoration: underline; }
.quote-text { margin-top: 4px; font-size: 14px; line-height: 1.5; color: var(--color-text-main); }
.quote-media { margin-top: 8px; }
.quote-media .imgs.one :deep(.el-image) { max-height: 280px; }
.topics { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
.tag { cursor: pointer; }
.actions {
  display: flex;
  gap: 2px;
  flex-wrap: wrap;
  margin-top: 2px;
}
.actions :deep(.el-button) {
  color: var(--color-text-sub);
  font-family: var(--font-mono);
  font-size: 12px;
  letter-spacing: 0.02em;
}
.actions :deep(.el-button.is-text:hover) {
  color: var(--brand-deep);
  background: var(--bg-tint-strong);
}
.actions :deep(.el-button.liked) {
  color: var(--brand-deep);
}
.count-num {
  font-family: var(--font-mono);
  font-size: 12px;
  margin-left: 2px;
  font-variant-numeric: tabular-nums;
}
</style>
