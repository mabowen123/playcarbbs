<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import http from '../api/http'
import PostCard from '../components/PostCard.vue'
import { useAuthStore } from '../stores/auth'
import { requireAuth } from '../utils/requireAuth'
import UserAvatar from '../components/UserAvatar.vue'

const { t } = useI18n()
const route = useRoute()
const auth = useAuthStore()
const router = useRouter()
const user = ref<any>(null)
const posts = ref<any[]>([])
const loading = ref(false)
const notFound = ref(false)

const isMeRoute = computed(() => route.name === 'me' || route.path === '/u')

const isOwnProfile = computed(() => {
  if (!user.value) return false
  if (isMeRoute.value) return true
  return !!auth.user && auth.user.username === user.value.username
})

function genderLabel(g?: string | null) {
  if (!g || g === 'secret') return t('profile.genderSecret')
  if (g === 'male') return t('profile.genderMale')
  if (g === 'female') return t('profile.genderFemale')
  if (g === 'other') return t('profile.genderOther')
  return t('profile.genderSecret')
}

const coverStyle = computed(() => {
  const url = user.value?.cover_url
  if (!url) return undefined
  return {
    backgroundImage: `url(${url})`,
    backgroundSize: 'cover',
    backgroundPosition: 'center',
  }
})

async function load() {
  loading.value = true
  notFound.value = false
  user.value = null
  posts.value = []
  try {
    if (isMeRoute.value) {
      if (!requireAuth(router, '/u')) return
      await auth.fetchMe()
      if (!auth.user?.username) {
        notFound.value = true
        return
      }
      user.value = auth.user
      const pr = await http.get(`/users/${auth.user.username}/posts`)
      posts.value = pr.data.data || []
      return
    }

    const u = String(route.params.username || '').trim()
    if (!u || /^\d+$/.test(u)) {
      notFound.value = true
      return
    }

    const [ur, pr] = await Promise.all([
      http.get(`/users/${encodeURIComponent(u)}`),
      http.get(`/users/${encodeURIComponent(u)}/posts`),
    ])
    user.value = ur.data.data
    posts.value = pr.data.data || []
  } catch (e: any) {
    notFound.value = true
    if (e?.response?.status !== 404) {
      ElMessage.error(e?.response?.data?.message || t('profile.loadFailed'))
    }
  } finally {
    loading.value = false
  }
}

async function toggleFollow() {
  if (!requireAuth(router)) return
  if (!user.value?.username || isOwnProfile.value) return
  const u = user.value.username
  try {
    if (user.value.is_following) {
      await http.delete(`/users/${u}/follow`)
      user.value.is_following = false
      user.value.followers_count = Math.max(0, (user.value.followers_count || 1) - 1)
      ElMessage.success(t('profile.unfollowOk'))
    } else {
      await http.post(`/users/${u}/follow`)
      user.value.is_following = true
      user.value.followers_count = (user.value.followers_count || 0) + 1
      ElMessage.success(t('profile.followOk'))
    }
  } catch (e: any) {
    ElMessage.error(e.response?.data?.message || t('profile.actionFailed'))
  }
}

const dmLoading = ref(false)

/** 主页发私信：打开/创建会话后进入私信页 */
async function startDm() {
  if (!requireAuth(router)) return
  if (!user.value?.username || isOwnProfile.value || dmLoading.value) return
  dmLoading.value = true
  try {
    const { data } = await http.post('/conversations', { username: user.value.username })
    const conv = data.data
    await router.push({ path: '/messages', query: { c: String(conv.id) } })
  } catch (e: any) {
    ElMessage.error(e.response?.data?.message || t('profile.dmFailed'))
  } finally {
    dmLoading.value = false
  }
}

onMounted(load)
watch(() => [route.path, route.params.username], load)
</script>

<template>
  <div class="profile" v-loading="loading">
    <el-empty v-if="!loading && notFound" :description="t('profile.notFound')" />

    <template v-else-if="user">
      <section class="cover">
        <div class="cover-bg" :style="coverStyle" />
        <div class="cover-inner">
          <UserAvatar :size="84" class="av" :src="user.avatar_url" />
          <div class="info">
            <h1>
              {{ user.name }}
              <small>@{{ user.username }}</small>
              <span v-if="isOwnProfile" class="me">{{ t('profile.me') }}</span>
            </h1>
            <p class="meta">
              <span class="chip">{{ genderLabel(user.gender) }}</span>
              <span v-if="user.location" class="chip">{{ user.location }}</span>
              <span v-if="user.birthday" class="chip">{{ t('profile.birthday') }} {{ user.birthday }}</span>
            </p>
            <p class="bio">{{ user.bio || t('profile.noBio') }}</p>
            <div class="stats">
              <span><b>{{ user.followings_count ?? 0 }}</b> {{ t('profile.follow') }}</span>
              <span><b>{{ user.followers_count ?? 0 }}</b> {{ t('profile.fans') }}</span>
              <span><b>{{ user.posts_count ?? posts.length }}</b> {{ t('profile.posts') }}</span>
            </div>
          </div>
          <div class="actions">
            <el-button v-if="isOwnProfile" @click="router.push('/settings')">
              {{ t('profile.editProfile') }}
            </el-button>
            <template v-if="!isOwnProfile">
              <el-button type="primary" @click="toggleFollow">
                {{ user.is_following ? t('profile.following') : t('profile.follow') }}
              </el-button>
              <el-button :loading="dmLoading" @click="startDm">
                {{ t('profile.dm') }}
              </el-button>
            </template>
          </div>
        </div>
      </section>

      <div class="feed-head">{{ t('profile.posts') }}</div>
      <PostCard v-for="p in posts" :key="p.id" :post="p" @refresh="load" />
      <el-empty v-if="!loading && !posts.length" :description="t('profile.noPosts')" />
    </template>
  </div>
</template>

<style scoped>
.profile { background: var(--bg-elevated); min-height: 200px; }
.cover { border-bottom: 1px solid var(--border-gray); }
.cover-bg {
  height: 128px;
  background: linear-gradient(120deg, #2a3038 0%, var(--brand-deep) 55%, var(--brand-main) 100%);
  background-size: cover;
  background-position: center;
  border-bottom: 1px solid var(--border-gray);
}
.cover-inner {
  display: flex;
  gap: 14px;
  align-items: flex-end;
  padding: 0 14px 14px;
  margin-top: -40px;
}
.av {
  border: 2px solid var(--avatar-ring);
  background: linear-gradient(135deg, var(--brand-sub), var(--brand-deep));
  color: var(--on-brand);
  flex-shrink: 0;
  box-shadow: 0 1px 0 rgba(18,21,26,.12);
  border-radius: var(--radius-sm) !important;
}
.info { flex: 1; min-width: 0; }
h1 {
  margin: 8px 0 4px;
  font-family: var(--font-display);
  font-size: 22px;
  font-weight: 700;
  letter-spacing: 0.02em;
  color: var(--color-text-main);
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 8px;
}
h1 small {
  color: var(--color-text-sub);
  font-weight: 400;
  font-size: 12px;
  font-family: var(--font-mono);
  letter-spacing: 0.02em;
}
.me {
  font-size: 10px;
  font-weight: 700;
  font-family: var(--font-mono);
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--brand-deep);
  border: 1px solid var(--border-tint);
  background: var(--bg-tint);
  border-radius: var(--radius-xs);
  padding: 2px 6px;
}
.meta {
  margin: 0 0 6px;
  color: var(--color-text-sub);
  font-size: 12px;
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  font-family: var(--font-mono);
}
.chip {
  display: inline-flex;
  align-items: center;
  padding: 1px 7px;
  border-radius: var(--radius-xs);
  background: var(--bg-soft);
  border: 1px solid var(--border-gray);
  font-size: 11px;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}
.bio { margin: 0 0 8px; color: var(--color-text-sub); font-size: 13px; line-height: 1.5; }
.stats {
  display: flex;
  gap: 16px;
  font-size: 12px;
  color: var(--color-text-sub);
  flex-wrap: wrap;
  font-family: var(--font-mono);
}
.stats b {
  color: var(--color-text-main);
  margin-right: 4px;
  font-variant-numeric: tabular-nums;
}
.actions { margin-bottom: 4px; display: flex; gap: 8px; flex-wrap: wrap; }
.feed-head {
  padding: 10px 14px;
  font-family: var(--font-display);
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  font-size: 13px;
  border-bottom: 1px solid var(--border-gray);
  color: var(--color-text-main);
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
}
</style>
