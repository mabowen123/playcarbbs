<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import zhCn from 'element-plus/es/locale/lang/zh-cn'
import enLocale from 'element-plus/es/locale/lang/en'
import { useAuthStore } from './stores/auth'
import { useBadgeStore } from './stores/badge'
import http from './api/http'
import { setStoredLocale, type AppLocale } from './i18n'
import { POLICY_ROUTES } from './config/policies'
import LangSwitcher from './components/LangSwitcher.vue'
import {
  ArrowRight,
  Bell,
  ChatDotRound,
  Compass,
  HomeFilled,
  Moon,
  Refresh,
  Search,
  Sunny,
  TrendCharts,
  User,
  Setting,
} from '@element-plus/icons-vue'
import { applyTheme, getStoredTheme, setStoredTheme, type AppTheme } from './theme'
import UserAvatar from './components/UserAvatar.vue'

const auth = useAuthStore()
const badge = useBadgeStore()
const router = useRouter()
const route = useRoute()
const { t, locale } = useI18n()
const hotTopics = ref<any[]>([])
const hotPosts = ref<any[]>([])
const recommendUsers = ref<any[]>([])
const hotKind = ref<'post' | 'topic'>('topic')
const searchQ = ref('')
const searchFocus = ref(false)
const searchSuggestOpen = ref(false)
const searchSuggestLoading = ref(false)
const searchSuggest = ref<{ users: any[]; posts: any[]; topics: any[] }>({
  users: [],
  posts: [],
  topics: [],
})
let searchSuggestTimer: ReturnType<typeof setTimeout> | null = null
let searchSuggestSeq = 0
const searchRootEl = ref<HTMLElement | null>(null)
const refreshingHot = ref(false)
const themeMode = ref<AppTheme>(getStoredTheme())

function toggleTheme() {
  themeMode.value = themeMode.value === 'dark' ? 'light' : 'dark'
}

watch(
  themeMode,
  (val) => {
    setStoredTheme(val)
    applyTheme(val)
  },
  { immediate: true },
)

/** 当前语言码（始终从 locale.value 读取，避免模板比较失败） */
const localeCode = computed<AppLocale>(() => (locale.value === 'en' ? 'en' : 'zh-CN'))
const elementLocale = computed(() => (localeCode.value === 'en' ? enLocale : zhCn))

async function loadSidebar() {
  refreshingHot.value = true
  try {
    const [topicsRes, exploreRes] = await Promise.all([
      http.get('/topics/hot'),
      http.get('/feed/explore'),
    ])
    hotTopics.value = topicsRes.data.data || []
    const posts = exploreRes.data.data || []
    hotPosts.value = posts.slice(0, 10)
    const map = new Map<string, any>()
    const me = auth.user?.username
    for (const p of posts) {
      const u = p.author || p.user
      if (u?.username && u.username !== me && !map.has(u.username)) map.set(u.username, u)
    }
    recommendUsers.value = Array.from(map.values()).slice(0, 6)
  } catch {
    /* ignore */
  } finally {
    refreshingHot.value = false
  }
}

onMounted(async () => {
  document.addEventListener('mousedown', onDocPointerDown)
  if (auth.token) {
    try {
      await auth.fetchMe()
      badge.start()
    } catch {
      auth.logout()
    }
  }
  await loadSidebar()
})

onUnmounted(() => {
  document.removeEventListener('mousedown', onDocPointerDown)
  if (searchSuggestTimer) clearTimeout(searchSuggestTimer)
})

watch(
  () => [route.path, route.query.q] as const,
  ([path, q]) => {
    if (String(path).startsWith('/search') && typeof q === 'string') {
      searchQ.value = q
    }
  },
  { immediate: true },
)

watch(
  localeCode,
  (val) => {
    setStoredLocale(val)
    document.documentElement.lang = val === 'en' ? 'en' : 'zh-CN'
  },
  { immediate: true },
)

function logout() {
  auth.logout()
  badge.stop()
  router.push('/login')
}

function onUserMenuCommand(cmd: string | number | object) {
  const c = String(cmd)
  if (c === 'profile') router.push('/u')
  else if (c === 'settings') router.push('/settings')
  else if (c === 'logout') logout()
}

function goSearch() {
  searchSuggestOpen.value = false
  router.push({ path: '/search', query: searchQ.value ? { q: searchQ.value } : {} })
}

const hasSearchSuggest = computed(() => {
  const s = searchSuggest.value
  return !!(s.users.length || s.posts.length || s.topics.length)
})

const showSearchPanel = computed(
  () => searchSuggestOpen.value && searchQ.value.trim().length > 0,
)

function scheduleSearchSuggest() {
  if (searchSuggestTimer) clearTimeout(searchSuggestTimer)
  const q = searchQ.value.trim()
  if (!q) {
    searchSuggest.value = { users: [], posts: [], topics: [] }
    searchSuggestOpen.value = false
    searchSuggestLoading.value = false
    return
  }
  searchSuggestTimer = setTimeout(() => {
    void runSearchSuggest(q)
  }, 280)
}

async function runSearchSuggest(q: string) {
  const seq = ++searchSuggestSeq
  searchSuggestLoading.value = true
  try {
    const { data } = await http.get('/search', { params: { q } })
    if (seq !== searchSuggestSeq) return
    const d = data.data || {}
    searchSuggest.value = {
      users: (d.users || []).slice(0, 5),
      posts: (d.posts || []).slice(0, 5),
      topics: (d.topics || []).slice(0, 5),
    }
    searchSuggestOpen.value = true
  } catch {
    if (seq !== searchSuggestSeq) return
    searchSuggest.value = { users: [], posts: [], topics: [] }
    searchSuggestOpen.value = true
  } finally {
    if (seq === searchSuggestSeq) searchSuggestLoading.value = false
  }
}

function onSearchInput() {
  scheduleSearchSuggest()
}

function onSearchFocus() {
  searchFocus.value = true
  if (searchQ.value.trim()) {
    searchSuggestOpen.value = true
    if (!hasSearchSuggest.value && !searchSuggestLoading.value) scheduleSearchSuggest()
  }
}

function onSearchBlur() {
  // 延迟，便于点击下拉项
  setTimeout(() => {
    searchFocus.value = false
  }, 180)
}

function closeSearchSuggest() {
  searchSuggestOpen.value = false
}

function goSearchSection(_section: 'posts' | 'users' | 'topics') {
  goSearch()
}

function pickUser(u: any) {
  closeSearchSuggest()
  router.push(`/u/${u.username}`)
}

function pickTopic(topic: any) {
  closeSearchSuggest()
  router.push(`/topics/${encodeURIComponent(topic.slug)}`)
}

function pickPost(p: any) {
  closeSearchSuggest()
  router.push(`/posts/${p.id}`)
}

function postSnippet(p: any) {
  const raw = String(p?.content || '').replace(/\s+/g, ' ').trim()
  if (!raw) return t('hot.imagePost')
  return raw.length > 48 ? raw.slice(0, 48) + '…' : raw
}

function onDocPointerDown(e: MouseEvent) {
  const root = searchRootEl.value
  if (!root) return
  if (!root.contains(e.target as Node)) closeSearchSuggest()
}

const isBare = computed(() => !!route.meta.bare || route.path === '/login' || route.path.startsWith('/policy/'))
const showChrome = computed(() => !isBare.value)
const activeMenu = computed(() => {
  if (route.path.startsWith('/settings')) return '/settings'
  if (route.path.startsWith('/hot')) return '/hot'
  if (route.path.startsWith('/notifications')) return '/notifications'
  if (route.path.startsWith('/messages')) return '/messages'
  if (route.path.startsWith('/search')) return '/search'
  // 「我」仅在自己的主页高亮：/u 或 /u/{当前用户名}
  if (route.path === '/u' || route.name === 'me') return '/u'
  if (route.name === 'user' || route.path.startsWith('/u/')) {
    const u = String(route.params.username || '').toLowerCase()
    const me = String(auth.user?.username || '').toLowerCase()
    if (me && u && u === me) return '/u'
    // 他人主页：不高亮「我」
    return ''
  }
  return '/'
})
</script>

<template>
  <el-config-provider :locale="elementLocale">
    <div class="shell" :class="{ 'is-dark': themeMode === 'dark' }">
      <!-- 顶栏：个人信息 / 多语言 / 日夜间（对齐微博顶栏） -->
      <header v-if="showChrome" class="top-nav">
        <div class="top-nav-inner">
          <div class="top-nav-left" @click="router.push('/')">
            <img class="brand-logo" src="/images/logo_orange.png" :alt="t('app.name')" />
          </div>

          <div ref="searchRootEl" class="top-nav-search-wrap">
            <div class="top-nav-search" :class="{ open: showSearchPanel }">
              <el-icon class="search-ico"><Search /></el-icon>
              <input
                v-model="searchQ"
                type="search"
                :placeholder="t('search.placeholderPlaycar')"
                autocomplete="off"
                @input="onSearchInput"
                @focus="onSearchFocus"
                @blur="onSearchBlur"
                @keyup.enter="goSearch"
              />
              <button type="button" class="search-go" @click="goSearch">{{ t('search.action') }}</button>
            </div>

            <div
              v-show="showSearchPanel"
              class="search-suggest"
              role="listbox"
              @mousedown.prevent
            >
              <div v-if="searchSuggestLoading" class="suggest-status">…</div>
              <template v-else>
                <template v-if="hasSearchSuggest">
                  <button
                    v-if="searchSuggest.posts.length"
                    type="button"
                    class="suggest-head"
                    @click="goSearchSection('posts')"
                  >
                    <span>{{ t('search.relatedPosts', { q: searchQ.trim() }) }}</span>
                    <el-icon><ArrowRight /></el-icon>
                  </button>
                  <button
                    v-for="p in searchSuggest.posts"
                    :key="'p'+p.id"
                    type="button"
                    class="suggest-item"
                    @click="pickPost(p)"
                  >
                    <el-icon class="si"><Search /></el-icon>
                    <span class="st">{{ postSnippet(p) }}</span>
                  </button>

                  <button
                    v-if="searchSuggest.users.length"
                    type="button"
                    class="suggest-head"
                    @click="goSearchSection('users')"
                  >
                    <span>{{ t('search.relatedUsers', { q: searchQ.trim() }) }}</span>
                    <el-icon><ArrowRight /></el-icon>
                  </button>
                  <button
                    v-for="u in searchSuggest.users"
                    :key="'u'+u.id"
                    type="button"
                    class="suggest-item user"
                    @click="pickUser(u)"
                  >
                    <UserAvatar :size="28" :src="u.avatar_url" />
                    <span class="st">
                      <span class="nm">{{ u.name || u.username }}</span>
                      <span class="un">@{{ u.username }}</span>
                    </span>
                  </button>

                  <button
                    v-if="searchSuggest.topics.length"
                    type="button"
                    class="suggest-head"
                    @click="goSearchSection('topics')"
                  >
                    <span>{{ t('search.relatedTopics', { q: searchQ.trim() }) }}</span>
                    <el-icon><ArrowRight /></el-icon>
                  </button>
                  <button
                    v-for="topic in searchSuggest.topics"
                    :key="'t'+topic.id"
                    type="button"
                    class="suggest-item"
                    @click="pickTopic(topic)"
                  >
                    <el-icon class="si"><Search /></el-icon>
                    <span class="st">#{{ topic.name }}#</span>
                  </button>
                </template>
                <div v-else class="suggest-status">{{ t('search.emptySuggest') }}</div>
                <button type="button" class="suggest-foot" @click="goSearch">
                  {{ t('search.goFull') }}
                  <el-icon><ArrowRight /></el-icon>
                </button>
              </template>
            </div>
          </div>

          <div class="top-nav-center">
            <button type="button" class="nav-ico" :class="{ active: activeMenu === '/' }" :title="t('nav.home')" @click="router.push('/')">
              <el-icon :size="22"><HomeFilled /></el-icon>
            </button>
            <button type="button" class="nav-ico" :class="{ active: activeMenu === '/hot' }" :title="t('nav.hot')" @click="router.push('/hot')">
              <el-icon :size="22"><TrendCharts /></el-icon>
            </button>
            <button
              v-if="auth.token"
              type="button"
              class="nav-ico"
              :class="{ active: activeMenu === '/messages' }"
              :title="t('nav.messages')"
              @click="router.push('/messages')"
            >
              <el-badge :value="badge.msgCount" :hidden="!badge.msgCount" :max="99" class="nav-badge">
                <el-icon :size="22"><ChatDotRound /></el-icon>
              </el-badge>
            </button>
            <button
              v-if="auth.token"
              type="button"
              class="nav-ico"
              :class="{ active: activeMenu === '/notifications' }"
              :title="t('nav.notifications')"
              @click="router.push('/notifications')"
            >
              <el-badge :value="badge.notifCount" :hidden="!badge.notifCount" :max="99" class="nav-badge">
                <el-icon :size="22"><Compass /></el-icon>
              </el-badge>
            </button>
          </div>

          <div class="top-nav-actions">
            <button
              type="button"
              class="icon-btn"
              :title="themeMode === 'dark' ? t('common.themeLight') : t('common.themeDark')"
              @click="toggleTheme"
            >
              <el-icon :size="18"><Moon v-if="themeMode === 'light'" /><Sunny v-else /></el-icon>
            </button>

            <LangSwitcher size="compact" />

            <template v-if="auth.token && auth.user">
              <el-dropdown trigger="click" @command="onUserMenuCommand">
                <button type="button" class="user-pill" :title="t('common.account')">
                  <UserAvatar :size="32" :src="auth.user.avatar_url" />
                  <span class="user-pill-name">{{ auth.user.name || auth.user.username }}</span>
                </button>
                <template #dropdown>
                  <el-dropdown-menu>
                    <el-dropdown-item command="profile">{{ t('nav.profile') }}</el-dropdown-item>
                    <el-dropdown-item command="settings">{{ t('nav.settings') }}</el-dropdown-item>
                    <el-dropdown-item divided command="logout">{{ t('nav.logout') }}</el-dropdown-item>
                  </el-dropdown-menu>
                </template>
              </el-dropdown>
            </template>
            <template v-else>
              <button
                type="button"
                class="chip primary"
                @click="router.push({ path: '/login', query: { redirect: route.fullPath } })"
              >
                {{ t('auth.login') }}
              </button>
            </template>
          </div>
        </div>
      </header>

      <div v-if="showChrome" class="page-wrap">
        <!-- 左：导航 -->
        <aside class="sidebar-left">
          <nav class="nav-list">
            <button type="button" class="nav-item" :class="{ active: activeMenu === '/' }" @click="router.push('/')">
              <el-icon><HomeFilled /></el-icon><span>{{ t('nav.home') }}</span>
            </button>
            <button
              v-if="auth.token"
              type="button"
              class="nav-item"
              :class="{ active: activeMenu === '/notifications' }"
              @click="router.push('/notifications')"
            >
              <el-badge :value="badge.notifCount" :hidden="!badge.notifCount" :max="99">
                <span class="nav-inner"><el-icon><Compass /></el-icon><span>{{ t('nav.notifications') }}</span></span>
              </el-badge>
            </button>
            <button
              v-if="auth.token"
              type="button"
              class="nav-item"
              :class="{ active: activeMenu === '/messages' }"
              @click="router.push('/messages')"
            >
              <el-badge :value="badge.msgCount" :hidden="!badge.msgCount" :max="99">
                <span class="nav-inner"><el-icon><ChatDotRound /></el-icon><span>{{ t('nav.messages') }}</span></span>
              </el-badge>
            </button>
            <button
              v-if="auth.token"
              type="button"
              class="nav-item"
              :class="{ active: activeMenu === '/u' }"
              @click="router.push('/u')"
            >
              <el-icon><User /></el-icon><span>{{ t('nav.profile') }}</span>
            </button>
            <button type="button" class="nav-item" :class="{ active: activeMenu === '/settings' }" @click="router.push('/settings')">
              <el-icon><Setting /></el-icon><span>{{ t('nav.settings') }}</span>
            </button>
          </nav>

        </aside>

        <!-- 中：主内容 -->
        <main class="main-content">
          <router-view />
        </main>

        <!-- 右：热搜 / 推荐 / 条款；语言切换仅在顶栏（及游客工具栏） -->
        <aside class="sidebar-right">
          <section class="hot-block">
            <div class="block-title">
              <span>{{ t('hot.title') }}</span>
              <button type="button" class="refresh" :disabled="refreshingHot" @click="loadSidebar">
                <el-icon><Refresh /></el-icon>{{ t('hot.refresh') }}
              </button>
            </div>
            <div class="hot-tabs">
              <button type="button" :class="{ active: hotKind === 'post' }" @click="hotKind = 'post'">{{ t('hot.posts') }}</button>
              <button type="button" :class="{ active: hotKind === 'topic' }" @click="hotKind = 'topic'">{{ t('hot.topics') }}</button>
            </div>
            <ul v-if="hotKind === 'topic'" class="hot-list">
              <li v-if="!hotTopics.length" class="empty">{{ t('hot.empty') }}</li>
              <li
                v-for="(item, i) in hotTopics.slice(0, 10)"
                :key="item.id"
                @click="router.push(`/topics/${encodeURIComponent(item.slug)}`)"
              >
                <span class="rank" :class="{ top: i < 3 }">{{ i + 1 }}</span>
                <span class="tt">#{{ item.name }}</span>
                <span class="s">{{ item.hot_score ?? item.posts_count ?? 0 }}</span>
              </li>
            </ul>
            <ul v-else class="hot-list">
              <li v-if="!hotPosts.length" class="empty">{{ t('hot.empty') }}</li>
              <li
                v-for="(item, i) in hotPosts"
                :key="item.id"
                @click="router.push(`/posts/${item.id}`)"
              >
                <span class="rank" :class="{ top: i < 3 }">{{ i + 1 }}</span>
                <span class="tt">{{ (item.content || t('hot.imagePost')).slice(0, 36) }}</span>
              </li>
            </ul>
          </section>

          <section class="hot-block">
            <div class="block-title">
              <span>{{ t('hot.recommend') }}</span>
              <button type="button" class="refresh" @click="loadSidebar">
                <el-icon><Refresh /></el-icon>{{ t('hot.refresh') }}
              </button>
            </div>
            <ul class="recommend-list">
              <li v-if="!recommendUsers.length" class="empty">{{ t('hot.emptyRecommend') }}</li>
              <li v-for="u in recommendUsers" :key="u.username" @click="router.push(`/u/${u.username}`)">
                <UserAvatar :size="36" :src="u.avatar_url" />
                <div class="ru">
                  <div class="name">{{ u.name || u.username }}</div>
                  <div class="muted">@{{ u.username }}</div>
                </div>
              </li>
            </ul>
          </section>

          <ul class="terms">
            <li><router-link :to="POLICY_ROUTES.terms">{{ t('auth.terms') }}</router-link></li>
            <li><router-link :to="POLICY_ROUTES.privacy">{{ t('auth.privacy') }}</router-link></li>
            <li><router-link :to="POLICY_ROUTES.cookie">{{ t('auth.cookie') }}</router-link></li>
            <li class="copy">© 2026 PlayCarBBS</li>
          </ul>
        </aside>
      </div>

      <!-- 窄屏底部导航（≤860px） -->
      <nav v-if="showChrome" class="mobile-tabbar" aria-label="Mobile">
        <button type="button" class="tab" :class="{ active: activeMenu === '/' }" @click="router.push('/')">
          <el-icon :size="22"><HomeFilled /></el-icon>
          <span>{{ t('nav.home') }}</span>
        </button>
        <button type="button" class="tab" :class="{ active: activeMenu === '/hot' }" @click="router.push('/hot')">
          <el-icon :size="22"><TrendCharts /></el-icon>
          <span>{{ t('nav.hot') }}</span>
        </button>
        <button
          v-if="auth.token"
          type="button"
          class="tab"
          :class="{ active: activeMenu === '/notifications' }"
          @click="router.push('/notifications')"
        >
          <el-badge :value="badge.notifCount" :hidden="!badge.notifCount" :max="99" class="tab-badge">
            <el-icon :size="22"><Bell /></el-icon>
          </el-badge>
          <span>{{ t('nav.notifications') }}</span>
        </button>
        <button
          v-if="auth.token"
          type="button"
          class="tab"
          :class="{ active: activeMenu === '/messages' }"
          @click="router.push('/messages')"
        >
          <el-badge :value="badge.msgCount" :hidden="!badge.msgCount" :max="99" class="tab-badge">
            <el-icon :size="22"><ChatDotRound /></el-icon>
          </el-badge>
          <span>{{ t('nav.messages') }}</span>
        </button>
        <button
          v-if="auth.token"
          type="button"
          class="tab"
          :class="{ active: activeMenu === '/u' }"
          @click="router.push('/u')"
        >
          <el-icon :size="22"><User /></el-icon>
          <span>{{ t('nav.profile') }}</span>
        </button>
        <button
          v-else
          type="button"
          class="tab"
          @click="router.push({ path: '/login', query: { redirect: route.fullPath } })"
        >
          <el-icon :size="22"><User /></el-icon>
          <span>{{ t('auth.login') }}</span>
        </button>
      </nav>

      <div v-else class="guest-shell">
        <div class="guest-toolbar">
          <button
            type="button"
            class="icon-btn"
            :title="themeMode === 'dark' ? t('common.themeLight') : t('common.themeDark')"
            @click="toggleTheme"
          >
            <el-icon :size="18"><Moon v-if="themeMode === 'light'" /><Sunny v-else /></el-icon>
          </button>
          <LangSwitcher />
        </div>
        <router-view />
      </div>
    </div>
  </el-config-provider>
</template>

<style scoped>
.shell {
  min-height: 100vh;
  background: var(--bg-card);
}

/* ===== 顶栏 ===== */
.top-nav {
  position: sticky;
  top: 0;
  z-index: 200;
  height: var(--top-nav-h);
  background: var(--nav-blur-bg);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid var(--border-gray);
}
.top-nav-inner {
  width: min(var(--page-w), 100%);
  height: 100%;
  margin: 0 auto;
  padding: 0 12px;
  display: grid;
  /* logo 列对齐左侧栏；搜索列固定弹性宽度，避免与 logo/图标互相挤压叠层 */
  grid-template-columns: minmax(160px, var(--left-w)) minmax(220px, 360px) minmax(0, 1fr) auto;
  align-items: center;
  column-gap: 20px;
  box-sizing: border-box;
}
.top-nav-left {
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  min-width: 0;
  max-width: 100%;
  overflow: hidden;
}
.brand-logo {
  height: 28px;
  width: auto;
  max-width: min(200px, 100%);
  display: block;
  object-fit: contain;
  object-position: left center;
  flex-shrink: 1;
}
.logo {
  width: 40px;
  height: 40px;
  border-radius: var(--radius-md);
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, var(--brand-main), var(--brand-deep));
  color: #fff;
  font-weight: 800;
  font-size: 18px;
  flex-shrink: 0;
}
.logo.sm {
  width: 34px;
  height: 34px;
  font-size: 15px;
  border-radius: var(--radius-sm);
}
.top-brand {
  font-family: var(--font-display);
  font-weight: 700;
  font-size: 16px;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.top-nav-search-wrap {
  position: relative;
  width: 100%;
  max-width: 360px;
  min-width: 0;
  z-index: 50;
}
.top-nav-search {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 38px;
  width: 100%;
  padding: 0 14px;
  border-radius: var(--radius-sm);
  background: var(--bg-soft);
  border: 1px solid transparent;
  min-width: 0;
  box-sizing: border-box;
  position: relative;
  z-index: 1;
  transition: border-color 0.2s, background 0.2s;
}
.top-nav-search:focus-within,
.top-nav-search.open {
  background: var(--bg-card);
  border-color: var(--brand-deep);
}
.search-suggest {
  position: absolute;
  left: 0;
  right: 0;
  top: calc(100% + 6px);
  max-height: min(70vh, 420px);
  overflow: auto;
  background: var(--bg-elevated);
  border: 1px solid var(--border-gray);
  border-radius: var(--radius-md);
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.18);
  padding: 6px 0;
  z-index: 60;
}
.suggest-head,
.suggest-foot {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  border: 0;
  background: transparent;
  color: var(--color-text-sub);
  font-size: 13px;
  padding: 10px 14px;
  cursor: pointer;
  text-align: left;
}
.suggest-head:hover,
.suggest-foot:hover {
  background: var(--bg-soft);
  color: var(--brand-deep);
}
.suggest-head + .suggest-item {
  /* visual group */
}
.suggest-item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  border: 0;
  background: transparent;
  color: var(--color-text-main);
  padding: 8px 14px;
  cursor: pointer;
  text-align: left;
  font-size: 14px;
}
.suggest-item:hover {
  background: var(--bg-soft);
}
.suggest-item .si {
  color: var(--color-text-sub);
  flex-shrink: 0;
}
.suggest-item .st {
  min-width: 0;
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.suggest-item.user .st {
  white-space: normal;
}
.suggest-item .nm {
  font-weight: 600;
  line-height: 1.2;
}
.suggest-item .un {
  font-size: 12px;
  color: var(--color-text-sub);
  font-family: var(--font-mono);
}
.suggest-status {
  padding: 16px 14px;
  text-align: center;
  color: var(--color-text-mute);
  font-size: 13px;
}
.suggest-foot {
  border-top: 1px solid var(--border-gray);
  margin-top: 4px;
  color: var(--brand-deep);
  font-weight: 600;
}
.top-nav-search input {
  flex: 1 1 auto;
  border: 0;
  outline: none;
  background: transparent;
  font-size: 14px;
  line-height: 1.2;
  color: var(--color-text-main);
  min-width: 0;
  width: 100%;
}
.top-nav-search input[type='search'] {
  -webkit-appearance: none;
  appearance: none;
}
.top-nav-search input[type='search']::-webkit-search-decoration,
.top-nav-search input[type='search']::-webkit-search-cancel-button,
.top-nav-search input[type='search']::-webkit-search-results-button,
.top-nav-search input[type='search']::-webkit-search-results-decoration {
  -webkit-appearance: none;
  appearance: none;
  display: none;
}
.top-nav-search input::placeholder { color: var(--color-text-sub); }
.top-nav-search .search-go {
  border: 0;
  background: transparent;
  color: var(--brand-deep);
  font-weight: 600;
  font-size: 13px;
  cursor: pointer;
  white-space: nowrap;
  padding: 0 2px;
  flex-shrink: 0;
}
.search-ico { color: var(--color-text-sub); flex-shrink: 0; }

.top-nav-center {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  min-width: 0;
}
.nav-ico {
  width: 48px;
  height: 48px;
  border: 0;
  background: transparent;
  border-radius: var(--radius-sm);
  color: var(--color-text-main);
  cursor: pointer;
  display: grid;
  place-items: center;
  position: relative;
}
.nav-ico:hover { background: var(--bg-soft); }
.nav-ico.active {
  color: var(--brand-deep);
}
.nav-ico.active::after {
  content: '';
  position: absolute;
  left: 12px;
  right: 12px;
  bottom: 4px;
  height: 3px;
  border-radius: var(--radius-xs);
  background: var(--brand-deep);
}
.nav-badge :deep(.el-badge__content) {
  transform: translateY(-2px) translateX(4px);
}

.top-nav-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  justify-content: flex-end;
  flex-shrink: 0;
}
.icon-btn {
  width: 36px;
  height: 36px;
  border: 1px solid var(--border-gray);
  background: var(--bg-card);
  border-radius: var(--radius-sm);
  display: grid;
  place-items: center;
  cursor: pointer;
  color: var(--color-text-main);
  padding: 0;
}
.icon-btn:hover {
  border-color: var(--border-gray);
  background: var(--bg-page);
}
.top-lang-select { width: 108px; }
.lang-select :deep(.el-select__wrapper) {
  border-radius: var(--radius-sm);
  min-height: 32px;
}
.user-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  border: 1px solid var(--border-gray);
  background: var(--bg-card);
  border-radius: var(--radius-sm);
  padding: 2px 12px 2px 2px;
  cursor: pointer;
  max-width: 160px;
  color: var(--color-text-main);
}
.user-pill:hover { background: var(--bg-page); }
.user-pill-name {
  font-size: 12px;
  font-weight: 600;
  font-family: var(--font-mono);
  letter-spacing: 0.02em;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 96px;
}
.chip {
  border: 1px solid var(--border-gray);
  background: var(--bg-card);
  border-radius: var(--radius-sm);
  height: 32px;
  padding: 0 14px;
  font-size: 13px;
  color: var(--color-text-main);
  cursor: pointer;
}
.chip:hover { border-color: var(--border-gray); background: var(--bg-page); }
.chip.primary {
  background: var(--brand-deep);
  border-color: var(--brand-deep);
  color: #fff;
  font-weight: 600;
}
.chip.primary:hover { filter: brightness(1.05); }

.page-wrap {
  display: flex;
  width: min(var(--page-w), 100%);
  margin: 0 auto;
  min-height: calc(100vh - var(--top-nav-h));
  box-sizing: border-box;
}
.sidebar-left {
  width: var(--left-w);
  min-width: var(--left-w);
  max-width: var(--left-w);
  position: sticky;
  top: var(--top-nav-h);
  align-self: flex-start;
  height: calc(100vh - var(--top-nav-h));
  padding: 8px 8px 20px 4px;
  display: flex;
  flex-direction: column;
  box-sizing: border-box;
  z-index: 99;
}
.nav-list {
  display: flex;
  flex-direction: column;
  gap: 4px;
  flex: 1;
  margin-top: 12px;
}
.nav-item {
  border: 0;
  background: transparent;
  text-align: left;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  border-radius: var(--radius-sm);
  font-size: 14px;
  font-weight: 600;
  font-family: var(--font-display);
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--color-text-main);
  cursor: pointer;
  width: 100%;
  box-sizing: border-box;
}
.nav-item :deep(.el-icon) { font-size: 18px; }
.nav-item:hover { background: var(--bg-soft); }
.nav-item.active {
  font-weight: 700;
  background: var(--bg-tint-strong);
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
  border-radius: var(--radius-sm);
}
.nav-item.active :deep(.el-icon) { color: var(--brand-deep); }
.nav-inner {
  display: inline-flex;
  align-items: center;
  gap: 14px;
}
.main-content {
  width: var(--center-w);
  min-width: 0;
  max-width: var(--center-w);
  flex: 0 0 auto;
  margin: 0 24px;
  padding: 0 0 24px;
  border-left: 1px solid var(--border-gray);
  border-right: 1px solid var(--border-gray);
  background: var(--bg-elevated);
  box-sizing: border-box;
  min-height: calc(100vh - var(--top-nav-h));
}

.sidebar-right {
  width: var(--right-w);
  min-width: var(--right-w);
  max-width: var(--right-w);
  position: sticky;
  top: var(--top-nav-h);
  align-self: flex-start;
  max-height: calc(100vh - var(--top-nav-h));
  overflow-y: auto;
  padding: 12px 0 32px;
  box-sizing: border-box;
  scrollbar-width: thin;
}
.hot-block {
  max-width: 347px;
  padding: 12px 12px 10px;
  margin: 12px 0 16px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border-gray);
  background: var(--bg-elevated);
  box-sizing: border-box;
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
}
.block-title {
  font-family: var(--font-display);
  font-size: 14px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  margin-bottom: 10px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  color: var(--color-text-main);
  gap: 10px;
  min-width: 0;
}
.block-title > span {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.block-title-actions {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
  flex-wrap: nowrap;
}
.refresh {
  border: 0;
  background: transparent;
  color: var(--color-text-sub);
  font-size: 11px;
  font-family: var(--font-mono);
  letter-spacing: 0.04em;
  text-transform: uppercase;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  opacity: 0.7;
  padding: 0;
  white-space: nowrap;
  flex-shrink: 0;
}
.refresh:hover { color: var(--brand-deep); opacity: 1; }
.hot-tabs {
  display: flex;
  background: var(--bg-soft);
  border: 1px solid var(--border-gray);
  border-radius: var(--radius-sm);
  height: 34px;
  padding: 3px;
  margin-bottom: 10px;
  gap: 0;
}
.hot-tabs button {
  flex: 1;
  border: 0;
  background: transparent;
  border-radius: var(--radius-xs);
  font-size: 11px;
  font-weight: 700;
  font-family: var(--font-display);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--color-text-sub);
  cursor: pointer;
  opacity: 0.9;
}
.hot-tabs button.active {
  background: var(--bg-elevated);
  color: var(--brand-deep);
  font-weight: 700;
  box-shadow: 0 1px 0 rgba(18,21,26,0.06);
}
.hot-list li,
.recommend-list li {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 4px;
  cursor: pointer;
  border-radius: var(--radius-xs);
}
.hot-list li:hover,
.recommend-list li:hover {
  background: var(--bg-hover);
}
.hot-list li:last-child,
.recommend-list li:last-child { padding-bottom: 4px; }
.hot-list .rank {
  width: 20px;
  flex-shrink: 0;
  font-style: normal;
  font-family: var(--font-mono);
  font-size: 13px;
  font-weight: 700;
  color: var(--color-text-mute);
  opacity: 1;
  text-align: center;
  font-variant-numeric: tabular-nums;
}
.hot-list .rank.top {
  color: var(--brand-deep);
  font-weight: 700;
  opacity: 1;
}
.hot-list .tt {
  flex: 1;
  min-width: 0;
  font-size: 14px;
  color: var(--color-text-main);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  padding-left: 4px;
}
.hot-list li:hover .tt { color: var(--brand-main); }
.hot-list .rank,
.hot-list .s {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
}
.hot-list .s {
  font-size: 12px;
  color: var(--color-text-sub);
  opacity: 0.56;
  flex-shrink: 0;
}
.hot-list .empty,
.recommend-list .empty {
  color: var(--color-text-mute);
  font-size: 13px;
  justify-content: center;
  cursor: default;
  padding: 20px 0;
}
.recommend-list li { gap: 12px; }
.recommend-list .ru { min-width: 0; flex: 1; }
.recommend-list .name {
  font-weight: 600;
  font-size: 14px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.recommend-list .muted {
  font-size: 12px;
  color: var(--color-text-sub);
}
.terms {
  padding: 8px 12px 24px;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 14px;
  font-size: 11px;
  font-family: var(--font-mono);
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--color-text-mute);
}
.terms a:hover { color: var(--brand-deep); text-decoration: underline; }
.terms .copy { width: 100%; margin-top: 4px; }

.guest-shell {
  position: relative;
  min-height: 100vh;
  min-height: 100dvh;
  display: flex;
  flex-direction: column;
  align-items: stretch;
  justify-content: stretch;
  padding: 0;
  background: var(--bg-page);
}
.guest-toolbar {
  position: absolute;
  top: 16px;
  right: 16px;
  z-index: 20;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 6px 8px;
  border-radius: var(--radius-sm);
  background: color-mix(in srgb, var(--bg-card) 88%, transparent);
  border: 1px solid var(--border-gray);
  box-shadow: 0 8px 24px rgba(15, 20, 25, 0.08);
  backdrop-filter: blur(10px);
}

@media (max-width: 1180px) {
  .sidebar-right { display: none; }
  .page-wrap { width: 100%; justify-content: center; }
  .main-content { margin: 0 12px; }
  .top-nav-inner {
    grid-template-columns: auto minmax(180px, 1fr) auto;
    column-gap: 12px;
  }
  .top-nav-center { display: none; }
  .top-nav-search-wrap { max-width: none; }
}
@media (max-width: 860px) {
  .sidebar-left { display: none; }
  .main-content {
    width: 100%;
    max-width: 100%;
    margin: 0;
    border-left: 0;
    border-right: 0;
    padding: 8px 12px 24px;
  }
  .page-wrap { width: 100%; }
  .top-brand { display: none; }
  .user-pill-name { display: none; }
  .top-nav {
    height: var(--top-nav-h);
  }
  .top-nav-inner {
    position: relative;
    grid-template-columns: auto minmax(36px, 1fr) auto;
    column-gap: 8px;
    padding: 0 10px;
  }
  .top-nav-left {
    z-index: 2;
  }
  .brand-logo {
    max-width: 108px;
    height: 22px;
  }
  .top-nav-actions {
    gap: 6px;
    z-index: 2;
  }
  .top-nav-actions .icon-btn {
    width: 34px;
    height: 34px;
    flex-shrink: 0;
    background: var(--bg-card);
    color: var(--color-text-main);
  }
  .top-nav-actions .user-pill {
    max-width: none;
    padding: 1px;
    border-radius: 999px;
  }
  .top-nav-search-wrap {
    max-width: none;
    min-width: 36px;
    justify-self: stretch;
  }
  /* 默认折叠成搜索图标，避免与语言/主题/头像挤叠 */
  .top-nav-search {
    width: 36px;
    height: 36px;
    padding: 0;
    gap: 0;
    justify-content: center;
    border-radius: var(--radius-sm);
    margin-left: auto;
  }
  .top-nav-search .search-go {
    display: none;
  }
  .top-nav-search .search-ico {
    margin: 0;
    pointer-events: none;
  }
  /* 折叠态仍保留可聚焦输入，点击图标即可展开 */
  .top-nav-search input {
    display: block;
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
    padding: 0;
    margin: 0;
  }
  /* 聚焦/展开时占满顶栏，下拉建议也对齐全宽 */
  .top-nav-search-wrap:focus-within,
  .top-nav-search-wrap:has(.top-nav-search.open) {
    position: absolute;
    left: 0;
    right: 0;
    top: 0;
    bottom: 0;
    z-index: 80;
    display: flex;
    align-items: center;
    padding: 0 10px;
    max-width: none;
    min-width: 0;
    background: var(--nav-blur-bg);
    backdrop-filter: blur(12px);
  }
  .top-nav-search:focus-within,
  .top-nav-search.open {
    position: relative;
    left: auto;
    right: auto;
    top: auto;
    transform: none;
    width: 100%;
    height: 40px;
    padding: 0 12px;
    gap: 8px;
    justify-content: flex-start;
    margin: 0;
    z-index: 1;
    background: var(--bg-card);
    border-color: color-mix(in srgb, var(--brand-deep) 35%, var(--border-gray));
    box-shadow: 0 8px 24px rgba(15, 20, 25, 0.12);
  }
  .top-nav-search:focus-within input,
  .top-nav-search.open input {
    position: static;
    inset: auto;
    opacity: 1;
    cursor: text;
    display: block;
    flex: 1;
    min-width: 0;
    width: 100%;
    height: auto;
    font-size: 16px; /* 避免 iOS 自动放大 */
  }
  .top-nav-search:focus-within .search-go,
  .top-nav-search.open .search-go {
    display: inline-flex;
    align-items: center;
  }
  .search-suggest {
    left: 10px;
    right: 10px;
    width: auto;
  }
  .top-lang-select { width: 90px; }
}

.mobile-tabbar {
  display: none;
}
@media (max-width: 860px) {
  .mobile-tabbar {
    display: flex;
    position: fixed;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 40;
    height: calc(56px + env(safe-area-inset-bottom, 0px));
    padding: 4px 4px calc(4px + env(safe-area-inset-bottom, 0px));
    background: var(--nav-blur-bg);
    backdrop-filter: blur(12px);
    border-top: 1px solid var(--border-gray);
    justify-content: space-around;
    align-items: flex-start;
    box-sizing: border-box;
  }
  .mobile-tabbar .tab {
    flex: 1;
    min-width: 0;
    border: 0;
    background: transparent;
    color: var(--color-text-sub);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    padding: 6px 2px;
    cursor: pointer;
    font-size: 10px;
    line-height: 1.2;
  }
  .mobile-tabbar .tab span {
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .mobile-tabbar .tab.active {
    color: var(--brand-deep);
    font-weight: 700;
  }
  .mobile-tabbar .tab-badge :deep(.el-badge__content) {
    transform: translateY(-2px) translateX(6px);
  }
  .main-content {
    padding-bottom: 72px !important;
  }
}
</style>
