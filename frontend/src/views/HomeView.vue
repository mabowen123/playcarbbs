<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import {
  ChatLineRound,
  Picture,
  Promotion,
  VideoCamera,
} from '@element-plus/icons-vue'
import http from '../api/http'
import PostCard from '../components/PostCard.vue'
import { useAuthStore } from '../stores/auth'
import { useRouter } from 'vue-router'
import { requireAuth } from '../utils/requireAuth'
import { fetchUploadToken, uploadToQiniu } from '../api/media'

const { t } = useI18n()
const auth = useAuthStore()
const router = useRouter()
const posts = ref<any[]>([])
const tab = ref<'home' | 'explore'>('explore')
const loading = ref(false)
const loadingMore = ref(false)
const nextCursor = ref<number | string | null>(null)
const hasMore = ref(false)
const draft = ref('')
const publishing = ref(false)
const files = ref<File[]>([])
const previews = ref<string[]>([])
const videoFile = ref<File | null>(null)
const videoPreview = ref('')
const fileInput = ref<HTMLInputElement | null>(null)
const videoInput = ref<HTMLInputElement | null>(null)
const showEmoji = ref(false)
const loadMoreSentinel = ref<HTMLElement | null>(null)
let feedObserver: IntersectionObserver | null = null

const emojis = ['😀','😂','🤣','😊','😍','🥰','😘','🤔','😅','👍','👏','🔥','❤️','🧡','🚗','🔧']

const canPublish = computed(() => !!draft.value.trim() || files.value.length > 0 || !!videoFile.value)

/** reset: 重新拉第一页；preserve: 保留现有列表（交互后静默刷新，不闪骨架） */
async function load(reset = true, opts: { preserve?: boolean } = {}) {
  if (reset) {
    loading.value = true
    nextCursor.value = null
    hasMore.value = false
    // 首屏 / 切 Tab：清空并走骨架；点赞/发布等回调用 preserve，避免整页灰闪
    if (!opts.preserve) {
      posts.value = []
    }
  } else {
    if (!hasMore.value || loadingMore.value || loading.value) return
    loadingMore.value = true
  }
  try {
    if (tab.value === 'home' && !auth.token) tab.value = 'explore'
    const url = tab.value === 'home' ? '/feed/home' : '/feed/explore'
    const params: Record<string, any> = { per_page: 20 }
    if (!reset && nextCursor.value != null) params.cursor = nextCursor.value
    const { data } = await http.get(url, { params })
    const chunk = data.data || []
    posts.value = reset ? chunk : posts.value.concat(chunk)
    nextCursor.value = data.meta?.next_cursor ?? null
    hasMore.value = !!(data.meta?.has_more && nextCursor.value)
  } catch (e: any) {
    ElMessage.error(e?.response?.data?.message || t('home.loadFailed'))
  } finally {
    loading.value = false
    loadingMore.value = false
  }
}

async function loadMore() {
  await load(false)
}

function setupFeedObserver() {
  feedObserver?.disconnect()
  feedObserver = null
  if (typeof IntersectionObserver === 'undefined') return
  feedObserver = new IntersectionObserver(
    (entries) => {
      if (entries.some((e) => e.isIntersecting)) {
        void loadMore()
      }
    },
    { root: null, rootMargin: '240px 0px', threshold: 0 },
  )
  if (loadMoreSentinel.value) feedObserver.observe(loadMoreSentinel.value)
}

watch([hasMore, posts], async () => {
  await nextTick()
  setupFeedObserver()
})

onBeforeUnmount(() => {
  feedObserver?.disconnect()
  feedObserver = null
})

function onPickFiles(e: Event) {
  if (!requireAuth(router)) {
    ;(e.target as HTMLInputElement).value = ''
    return
  }
  const list = Array.from((e.target as HTMLInputElement).files || [])
  const next = [...files.value, ...list].slice(0, 9)
  files.value = next
  previews.value.forEach((u) => URL.revokeObjectURL(u))
  previews.value = next.map((f) => URL.createObjectURL(f))
  ;(e.target as HTMLInputElement).value = ''
}


function onPickVideo(e: Event) {
  const input = e.target as HTMLInputElement
  const f = input.files?.[0]
  input.value = ''
  if (!f) return
  if (!requireAuth(router)) return
  if (videoPreview.value) URL.revokeObjectURL(videoPreview.value)
  videoFile.value = f
  videoPreview.value = URL.createObjectURL(f)
}

function clearVideo() {
  if (videoPreview.value) URL.revokeObjectURL(videoPreview.value)
  videoFile.value = null
  videoPreview.value = ''
}

function removeFile(i: number) {
  URL.revokeObjectURL(previews.value[i])
  files.value.splice(i, 1)
  previews.value.splice(i, 1)
}

function insertText(snippet: string) {
  if (!requireAuth(router)) return
  draft.value = `${draft.value}${snippet}`
  showEmoji.value = false
}

async function publish() {
  if (!requireAuth(router)) return
  if (!canPublish.value) return
  publishing.value = true
  try {
    const image_urls: string[] = []
    for (const file of files.value) {
      try {
        const ext = (file.name.split('.').pop() || 'jpg').toLowerCase().replace(/[^a-z0-9]/g, '') || 'jpg'
        const tokenInfo = await fetchUploadToken('image', ext)
        const key = await uploadToQiniu(file, tokenInfo)
        image_urls.push(key)
      } catch (err: any) {
        ElMessage.error(err?.message || t('home.imageUploadFailed'))
        return
      }
    }
    const video_urls: string[] = []
    if (videoFile.value) {
      try {
        const ext = (videoFile.value.name.split('.').pop() || 'mp4').toLowerCase().replace(/[^a-z0-9]/g, '') || 'mp4'
        const tokenInfo = await fetchUploadToken('video', ext)
        const key = await uploadToQiniu(videoFile.value, tokenInfo)
        video_urls.push(key)
      } catch (err: any) {
        ElMessage.error(err?.message || t('home.videoUploadFailed'))
        return
      }
    }
    await http.post('/posts', {
      content: draft.value.trim() || null,
      image_urls: image_urls.length ? image_urls : undefined,
      video_urls: video_urls.length ? video_urls : undefined,
    })
    ElMessage.success(t('home.published'))
    resetComposer()
    // 发帖后去个人主页查看刚发的帖（最新在上）
    await router.push('/u')
    return
  } catch (e: any) {
    ElMessage.error(e?.response?.data?.message || t('home.publishFailed'))
  } finally {
    publishing.value = false
  }
}

function resetComposer() {
  draft.value = ''
  files.value = []
  previews.value.forEach((u) => URL.revokeObjectURL(u))
  previews.value = []
  clearVideo()
  showEmoji.value = false
}

function switchTab(name: string | number) {
  const next = name as 'home' | 'explore'
  if (next === 'home' && !auth.token) {
    requireAuth(router, '/')
    return
  }
  tab.value = next
  load()
}

watch(() => auth.token, () => load())

onMounted(() => {
  tab.value = 'explore'
  load()
})
</script>

<template>
  <div class="home">
    <!-- 对齐改装站 publishing-box -->
    <section class="publishing-box">
      <div v-if="!auth.token" class="guest-banner">
        {{ t('guest.browseOnly') }}
        <button type="button" class="link" @click="requireAuth(router)">{{ t('auth.login') }}</button>
        {{ t('guest.toPost') }}
      </div>
      <div class="publishing-wrap">
        <textarea
          v-model="draft"
          rows="3"
          maxlength="2000"
          :placeholder="t('home.placeholder')"
          @focus="() => { if (!auth.token) requireAuth(router) }"
        />
      </div>

      <div v-if="previews.length || videoPreview" class="upload-list">
        <div v-for="(src, i) in previews" :key="src" class="thumb">
          <img :src="src" alt="" />
          <button type="button" class="rm" @click="removeFile(i)">×</button>
        </div>
        <div v-if="videoPreview" class="thumb video-thumb">
          <video :src="videoPreview" muted />
          <button type="button" class="rm" @click="clearVideo">×</button>
        </div>
      </div>

      <div class="publishing-toolbar">
        <div class="tool-icons">
          <button type="button" class="tool" :title="t('home.images')" @click="fileInput?.click()">
            <el-icon><Picture /></el-icon>
          </button>
          <button type="button" class="tool" :title="t('home.video')" @click="videoInput?.click()">
            <el-icon><VideoCamera /></el-icon>
          </button>
          <button type="button" class="tool" :title="t('home.emoji')" @click="showEmoji = !showEmoji">
            <el-icon><ChatLineRound /></el-icon>
          </button>
          <button type="button" class="tool" title="@" @click="insertText('@')">@</button>
          <button type="button" class="tool" title="#" @click="insertText('#')">#</button>
          <input ref="fileInput" type="file" accept="image/*" multiple hidden @change="onPickFiles" />
          <input ref="videoInput" type="file" accept="video/mp4,video/webm,video/quicktime" hidden @change="onPickVideo" />
        </div>
        <button
          type="button"
          class="btn-publish"
          :disabled="!canPublish || publishing"
          @click="publish"
        >
          <el-icon v-if="!publishing"><Promotion /></el-icon>
          {{ publishing ? t('common.loading') : t('home.publish') }}
        </button>
      </div>

      <div v-if="showEmoji" class="emoji-panel">
        <button v-for="e in emojis" :key="e" type="button" @click="insertText(e)">{{ e }}</button>
      </div>
    </section>

    <div class="feed-tabs">
      <button type="button" :class="{ active: tab === 'home' }" @click="switchTab('home')">{{ t('home.following') }}</button>
      <button type="button" :class="{ active: tab === 'explore' }" @click="switchTab('explore')">{{ t('home.explore') }}</button>
    </div>
    <div class="post-list-wrap" :aria-busy="loading">
      <!-- 顶栏细进度：有内容时的软刷新 / 骨架上方都可用，绝不盖灰罩 -->
      <div v-if="loading" class="feed-progress" aria-hidden="true"><i /></div>

      <div v-if="loading && !posts.length" class="feed-skeleton-list" aria-hidden="true">
        <div v-for="n in 4" :key="'sk-' + n" class="feed-skeleton">
          <div class="sk-row">
            <div class="sk-avatar" />
            <div class="sk-main">
              <div class="sk-line w36" />
              <div class="sk-line w22" />
              <div class="sk-line w92" />
              <div class="sk-line w64" />
              <div class="sk-actions">
                <span /><span /><span /><span />
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="feed-items" :class="{ 'is-soft-loading': loading && posts.length }">
        <PostCard v-for="p in posts" :key="p.id" :post="p" @refresh="() => load(true, { preserve: true })" />
      </div>

      <div v-if="!loading && !posts.length" class="no-more">{{ t('home.empty') }}</div>
      <div v-if="hasMore" ref="loadMoreSentinel" class="no-more load-sentinel">
        <button type="button" class="load-more" :disabled="loadingMore" @click="loadMore">
          {{ loadingMore ? t('common.loading') : t('home.loadMore') }}
        </button>
      </div>
      <div v-else-if="!loading && posts.length" class="no-more">{{ t('home.noMore') }}</div>
    </div>
  </div>
</template>

<style scoped>
.home {
  background: var(--bg-elevated);
  min-height: 100%;
}
.home :deep(.el-tabs__header) {
  margin: 0;
  padding: 0 12px;
  background: var(--tab-sticky-bg);
  backdrop-filter: blur(8px);
  position: sticky;
  top: 0;
  z-index: 5;
  border-bottom: 1px solid var(--border-gray);
}
.home :deep(.el-tabs__nav-wrap::after) { height: 1px; background: var(--border-gray); }
.home :deep(.el-tabs__item) {
  height: 44px;
  font-family: var(--font-display);
  font-size: 14px !important;
  letter-spacing: 0.08em;
}
.publishing-box {
  border-bottom: 1px solid var(--border-gray);
  padding: 12px 14px !important;
  background: var(--bg-elevated);
  box-shadow: inset var(--rail-w) 0 0 transparent;
}
.publishing-box:focus-within {
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
}
.publishing-wrap textarea {
  font-size: 14px !important;
  font-family: var(--font-body) !important;
  line-height: 1.5 !important;
}
.guest-banner {
  font-size: 13px;
  color: var(--color-text-sub);
  background: var(--bg-tint);
  border: 1px solid var(--border-tint);
  border-radius: var(--radius-sm);
  padding: 10px 12px;
  margin-bottom: 10px;
}
.guest-banner .link {
  border: 0;
  background: none;
  color: var(--brand-deep);
  font-weight: 700;
  cursor: pointer;
  padding: 0 4px;
}
.publishing-wrap textarea {
  width: 100%;
  border: 0;
  resize: none;
  outline: none;
  font-size: 17px;
  line-height: 1.5;
  color: var(--color-text-main);
  font-family: inherit;
  min-height: 88px;
  background: transparent;
}
.publishing-wrap textarea::placeholder { color: var(--color-text-mute); }
.upload-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin: 8px 0;
}
.thumb {
  width: 88px;
  height: 88px;
  border-radius: var(--radius-sm);
  overflow: hidden;
  position: relative;
  background: var(--bg-soft);
}
.thumb img { width: 100%; height: 100%; object-fit: cover; }
.thumb .rm {
  position: absolute;
  top: 4px;
  right: 4px;
  width: 20px;
  height: 20px;
  border: 0;
  border-radius: var(--radius-sm);
  background: var(--overlay-scrim);
  color: var(--on-brand);
  cursor: pointer;
  line-height: 1;
}
.publishing-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-top: 10px;
  margin-top: 8px;
  border-top: 1px solid var(--border-gray);
}
.tool-icons { display: flex; gap: 4px; align-items: center; }
.tool {
  width: 36px;
  height: 36px;
  border: 0;
  border-radius: var(--radius-sm);
  background: transparent;
  color: var(--brand-deep);
  font-weight: 700;
  cursor: pointer;
  display: grid;
  place-items: center;
  font-size: 16px;
}
.tool:hover { background: var(--bg-tint-strong); }
.btn-publish {
  min-width: 96px;
  height: 36px;
  border: 0;
  border-radius: var(--radius-sm);
  background: var(--brand-deep);
  color: var(--on-brand);
  font-weight: 700;
  font-size: 15px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  padding: 0 18px;
}
.btn-publish:disabled {
  background: var(--danger-soft);
  cursor: not-allowed;
}
.emoji-panel {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 8px;
  padding: 8px;
  background: var(--bg-soft);
  border-radius: var(--radius-md);
}
.emoji-panel button {
  border: 0;
  background: transparent;
  font-size: 20px;
  cursor: pointer;
  width: 36px;
  height: 36px;
  border-radius: var(--radius-sm);
}
.emoji-panel button:hover { background: var(--bg-card); }
.feed-tabs {
  display: flex;
  height: var(--feed-tabs-h);
  border-bottom: 1px solid var(--border-gray);
  position: sticky;
  top: var(--top-nav-h);
  background: var(--tab-sticky-bg);
  z-index: 10;
  backdrop-filter: blur(8px);
}
.feed-tabs button {
  flex: 1;
  border: 0;
  background: transparent;
  padding: 0 8px;
  height: 100%;
  font-size: 15px;
  line-height: 1;
  color: var(--color-text-sub);
  cursor: pointer;
  position: relative;
  font-weight: 600;
}
.feed-tabs button.active { color: var(--color-text-main); font-weight: 800; font-family: var(--font-display); letter-spacing: 0.06em; text-transform: uppercase; }
.feed-tabs button.active::after {
  content: '';
  position: absolute;
  left: 50%;
  bottom: 0;
  transform: translateX(-50%);
  width: 56px;
  height: 3px;
  border-radius: var(--radius-sm);
  background: var(--brand-deep);
}
.post-list-wrap { position: relative; min-height: 240px; }
.feed-progress {
  position: sticky;
  top: calc(var(--top-nav-h) + var(--feed-tabs-h));
  z-index: 9;
  height: 2px;
  margin: 0;
  overflow: hidden;
  background: color-mix(in srgb, var(--brand-deep) 12%, transparent);
  pointer-events: none;
}
.feed-progress i {
  display: block;
  height: 100%;
  width: 36%;
  border-radius: var(--radius-pill);
  background: linear-gradient(90deg, transparent, var(--brand-deep), transparent);
  animation: feed-slide 0.9s ease-in-out infinite;
}
@keyframes feed-slide {
  0% { transform: translateX(-130%); }
  100% { transform: translateX(340%); }
}
.feed-skeleton-list { padding: 4px 0 8px; }
.feed-skeleton {
  padding: 16px 4px;
  border-bottom: 1px solid var(--border-gray);
}
.sk-row { display: flex; gap: 12px; }
.sk-avatar {
  width: 44px;
  height: 44px;
  border-radius: var(--radius-sm);
  background: var(--bg-soft);
  flex-shrink: 0;
}
.sk-main { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 10px; padding-top: 2px; }
.sk-line {
  height: 11px;
  border-radius: var(--radius-sm);
  background: linear-gradient(90deg, var(--bg-soft) 20%, var(--bg-elevated) 50%, var(--bg-soft) 80%);
  background-size: 220% 100%;
  animation: sk-shimmer 1.15s ease-in-out infinite;
}
.sk-line.w36 { width: 36%; }
.sk-line.w22 { width: 22%; height: 9px; opacity: 0.85; }
.sk-line.w92 { width: 92%; }
.sk-line.w64 { width: 64%; }
.sk-actions {
  display: flex;
  gap: 28px;
  margin-top: 6px;
}
.sk-actions span {
  width: 42px;
  height: 10px;
  border-radius: var(--radius-sm);
  background: var(--bg-soft);
  opacity: 0.75;
}
@keyframes sk-shimmer {
  0% { background-position: 100% 0; }
  100% { background-position: -100% 0; }
}
.feed-items.is-soft-loading {
  opacity: 0.55;
  pointer-events: none;
  transition: opacity 0.15s ease;
}
.feed-items {
  transition: opacity 0.15s ease;
}
.no-more {
  text-align: center;
  color: var(--color-text-mute);
  font-size: 13px;
  padding: 24px 12px 40px;
}
.video-thumb video {
  width: 100%;
  height: 100%;
  object-fit: cover;
  background: #000;
}
.load-more {
  display: block;
  margin: 12px auto 24px;
  border: 1px solid var(--border-gray);
  background: var(--bg-card);
  color: var(--brand-deep);
  border-radius: var(--radius-sm);
  padding: 8px 20px;
  cursor: pointer;
  font-weight: 600;
}
.load-more:hover { background: var(--bg-soft); }
</style>
