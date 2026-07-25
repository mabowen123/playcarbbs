<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import http from '../api/http'

const { t } = useI18n()
const topics = ref<any[]>([])
const posts = ref<any[]>([])
const loading = ref(false)
const kind = ref<'topic' | 'post'>('topic')
const router = useRouter()

onMounted(async () => {
  loading.value = true
  try {
    const [topicsRes, exploreRes] = await Promise.all([
      http.get('/topics/hot'),
      http.get('/feed/explore'),
    ])
    topics.value = topicsRes.data.data || []
    posts.value = (exploreRes.data.data || []).slice(0, 20)
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="hot-page" v-loading="loading">
    <div class="head">
      <h1>{{ t('hot.title') }}</h1>
      <p class="sub">{{ t('hot.pageHint') }}</p>
    </div>

    <div class="tabs">
      <button type="button" :class="{ active: kind === 'topic' }" @click="kind = 'topic'">
        {{ t('hot.topics') }}
      </button>
      <button type="button" :class="{ active: kind === 'post' }" @click="kind = 'post'">
        {{ t('hot.posts') }}
      </button>
    </div>

    <ul v-if="kind === 'topic'" class="rank-list">
      <li v-if="!topics.length" class="empty">{{ t('hot.empty') }}</li>
      <li
        v-for="(item, i) in topics"
        :key="item.id"
        @click="router.push(`/topics/${encodeURIComponent(item.slug)}`)"
      >
        <span class="rank" :class="{ top: i < 3 }">{{ i + 1 }}</span>
        <div class="meta">
          <div class="name">#{{ item.name }}#</div>
          <div class="score">{{ t('hot.score') }} · {{ item.hot_score ?? item.posts_count ?? 0 }}</div>
        </div>
      </li>
    </ul>

    <ul v-else class="rank-list">
      <li v-if="!posts.length" class="empty">{{ t('hot.empty') }}</li>
      <li
        v-for="(item, i) in posts"
        :key="item.id"
        @click="router.push(`/posts/${item.id}`)"
      >
        <span class="rank" :class="{ top: i < 3 }">{{ i + 1 }}</span>
        <div class="meta">
          <div class="name">{{ (item.content || t('hot.imagePost')).slice(0, 80) }}</div>
          <div class="score">@{{ item.author?.username || item.user?.username || '—' }}</div>
        </div>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.hot-page {
  background: var(--bg-elevated);
  min-height: 280px;
  padding-bottom: 24px;
}
.head {
  padding: 14px 14px 10px;
  border-bottom: 1px solid var(--border-gray);
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
}
.head h1 {
  margin: 0;
  font-family: var(--font-display);
  font-size: 18px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--color-text-main);
}
.sub {
  margin: 6px 0 0;
  font-size: 12px;
  color: var(--color-text-sub);
  font-family: var(--font-mono);
  letter-spacing: 0.04em;
}
.tabs {
  display: flex;
  gap: 0;
  margin: 12px 14px;
  padding: 3px;
  border-radius: var(--radius-sm);
  background: var(--bg-soft);
  border: 1px solid var(--border-gray);
}
.tabs button {
  flex: 1;
  border: 0;
  background: transparent;
  border-radius: var(--radius-xs);
  height: 34px;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--color-text-sub);
  cursor: pointer;
  font-family: var(--font-display);
}
.tabs button.active {
  background: var(--bg-elevated);
  color: var(--brand-deep);
  box-shadow: 0 1px 0 rgba(18, 21, 26, 0.06);
}
.rank-list {
  list-style: none;
  margin: 0;
  padding: 0 8px 16px;
}
.rank-list li {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 11px 10px;
  border-radius: var(--radius-xs);
  cursor: pointer;
}
.rank-list li:hover { background: var(--bg-hover); }
.rank-list .empty {
  justify-content: center;
  color: var(--color-text-mute);
  cursor: default;
  padding: 40px 0;
  font-family: var(--font-mono);
  font-size: 12px;
}
.rank {
  width: 28px;
  text-align: center;
  font-weight: 700;
  font-size: 14px;
  font-family: var(--font-mono);
  color: var(--color-text-mute);
  flex-shrink: 0;
  line-height: 1.4;
  font-variant-numeric: tabular-nums;
}
.rank.top { color: var(--brand-deep); }
.meta { min-width: 0; flex: 1; display: flex; flex-direction: column; gap: 4px; }
.name {
  margin: 0;
  font-size: 14px;
  font-weight: 600;
  color: var(--color-text-main);
  line-height: 1.4;
}
.score {
  font-size: 11px;
  color: var(--color-text-mute);
  font-family: var(--font-mono);
  letter-spacing: 0.02em;
  font-variant-numeric: tabular-nums;
}
</style>
