<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import http from '../api/http'
import PostCard from '../components/PostCard.vue'

const { t } = useI18n()
const route = useRoute()
const topic = ref<any>(null)
const posts = ref<any[]>([])
const loading = ref(false)

const loadError = ref('')

async function load() {
  loading.value = true
  loadError.value = ''
  topic.value = null
  posts.value = []
  try {
    const slug = route.params.slug as string
    const [topicRes, postRes] = await Promise.all([
      http.get(`/topics/${encodeURIComponent(slug)}`),
      http.get(`/topics/${encodeURIComponent(slug)}/posts`),
    ])
    topic.value = topicRes.data.data
    posts.value = postRes.data.data || []
  } catch (e: any) {
    loadError.value = e?.response?.data?.msg || e?.message || t('topic.notFound')
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(() => route.params.slug, load)
</script>

<template>
  <div v-loading="loading" class="topic-page">
    <header v-if="topic" class="topic-head">
      <p class="section-kicker">TOPIC</p>
      <h2>#{{ topic.name }}#</h2>
      <p class="heat">{{ t('topic.heat', { n: topic.hot_score || topic.posts_count || 0 }) }}</p>
    </header>
    <div v-else-if="!loading && loadError" class="topic-empty">{{ loadError }}</div>
    <div v-else-if="!loading && !topic" class="topic-empty">{{ t('topic.notFound') }}</div>
    <PostCard v-for="p in posts" :key="p.id" :post="p" />
    <div v-if="topic && !loading && !posts.length" class="topic-empty">{{ t('topic.emptyPosts') }}</div>
  </div>
</template>

<style scoped>
.topic-page {
  background: var(--bg-elevated);
  min-height: 200px;
}
.topic-head {
  padding: 14px 14px 12px;
  border-bottom: 1px solid var(--border-gray);
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
  background: var(--bg-card);
  margin-bottom: 0;
}
.topic-head h2 {
  margin: 4px 0 6px;
  font-family: var(--font-display);
  font-size: 22px;
  font-weight: 700;
  letter-spacing: 0.02em;
  color: var(--color-text-main);
}
.heat {
  margin: 0;
  color: var(--color-text-sub);
  font-family: var(--font-mono);
  font-size: 12px;
  letter-spacing: 0.04em;
}
.topic-empty {
  padding: 40px 16px;
  text-align: center;
  color: var(--color-text-mute);
  font-family: var(--font-mono);
  font-size: 12px;
  letter-spacing: 0.04em;
}
</style>
