<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import http from '../api/http'
import PostCard from '../components/PostCard.vue'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const loading = ref(false)
const result = ref<any>({ users: [], posts: [], topics: [] })
const searched = ref(false)

const q = computed(() => String(route.query.q || '').trim())

async function search(keyword: string) {
  if (!keyword) {
    result.value = { users: [], posts: [], topics: [] }
    searched.value = false
    return
  }
  loading.value = true
  try {
    const { data } = await http.get('/search', { params: { q: keyword } })
    result.value = data.data || { users: [], posts: [], topics: [] }
    searched.value = true
  } finally {
    loading.value = false
  }
}

watch(
  q,
  (val) => {
    void search(val)
  },
  { immediate: true },
)
</script>

<template>
  <div class="search-page" v-loading="loading">
    <header class="search-head">
      <h2 class="title">
        <template v-if="q">{{ t('search.resultsFor', { q }) }}</template>
        <template v-else>{{ t('search.pageTitle') }}</template>
      </h2>
      <p v-if="!q" class="hint">{{ t('search.useTopBar') }}</p>
    </header>

    <div v-if="result.users?.length" class="section">
      <h3 class="section-title">{{ t('search.users') }}</h3>
      <div class="chip-row">
        <button
          v-for="u in result.users"
          :key="u.id"
          type="button"
          class="chip-spec click"
          @click="router.push(`/u/${u.username}`)"
        >@{{ u.username }} · {{ u.name }}</button>
      </div>
    </div>

    <div v-if="result.topics?.length" class="section">
      <h3 class="section-title">{{ t('search.topics') }}</h3>
      <div class="chip-row">
        <button
          v-for="topic in result.topics"
          :key="topic.id"
          type="button"
          class="chip-spec click"
          @click="router.push(`/topics/${encodeURIComponent(topic.slug)}`)"
        >#{{ topic.name }}#</button>
      </div>
    </div>

    <div v-if="result.posts?.length" class="section posts">
      <h3 class="section-title">{{ t('search.posts') }}</h3>
      <PostCard v-for="p in result.posts" :key="p.id" :post="p" />
    </div>

    <p
      v-if="searched && !result.users?.length && !result.topics?.length && !result.posts?.length"
      class="empty"
    >{{ t('search.emptySuggest') }}</p>
  </div>
</template>

<style scoped>
.search-page {
  background: var(--bg-elevated);
  min-height: 200px;
  padding-bottom: 24px;
}
.search-head {
  padding: 14px 14px 10px;
  border-bottom: 1px solid var(--border-gray);
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
  background: var(--bg-card);
}
.search-head .title {
  margin: 0;
  font-family: var(--font-display);
  font-size: 16px;
  font-weight: 700;
  color: var(--color-text-main);
  letter-spacing: 0.02em;
}
.search-head .hint {
  margin: 6px 0 0;
  font-size: 13px;
  color: var(--color-text-sub);
}
.section {
  padding: 12px 0 4px;
}
.section-title {
  margin: 0 14px 10px;
  font-family: var(--font-display);
  font-weight: 700;
  font-size: 13px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--color-text-main);
}
.chip-row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding: 0 14px 8px;
}
.chip-row .chip-spec {
  border: 1px solid var(--border-gray);
  background: var(--bg-soft);
  color: var(--color-text-main);
  border-radius: var(--radius-xs);
  padding: 4px 8px;
  font-family: var(--font-mono);
  font-size: 12px;
  cursor: pointer;
}
.chip-row .chip-spec:hover {
  border-color: var(--brand-deep);
  color: var(--brand-deep);
  background: var(--bg-tint);
}
.section.posts { padding-top: 4px; }
.empty {
  padding: 32px;
  text-align: center;
  color: var(--color-text-mute);
  font-family: var(--font-mono);
  font-size: 12px;
}
.click { cursor: pointer; }
</style>
