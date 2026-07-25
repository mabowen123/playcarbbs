<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { isPolicySlug, type PolicySlug } from '../config/policies'

const route = useRoute()
const router = useRouter()
const { t, tm, locale } = useI18n()

const slug = computed<PolicySlug>(() => {
  const s = String(route.params.slug || '')
  return isPolicySlug(s) ? s : 'terms'
})

const title = computed(() => t(`policy.${slug.value}.title`))

const sections = computed(() => {
  const raw = tm(`policy.${slug.value}.sections`) as Array<{ h: string; p: string }> | unknown
  return Array.isArray(raw) ? raw : []
})

const updated = computed(() => t('policy.updated'))

function goBack() {
  if (window.history.length > 1) router.back()
  else router.push('/login')
}
</script>

<template>
  <el-card class="policy-card" shadow="never">
    <div class="toolbar">
      <el-button text type="primary" @click="goBack">{{ t('policy.back') }}</el-button>
      <el-tag size="small" type="info">{{ locale === 'en' ? 'EN' : '中文' }}</el-tag>
    </div>
    <h1>{{ title }}</h1>
    <p class="meta">{{ updated }}</p>
    <section v-for="(sec, i) in sections" :key="i" class="sec">
      <h2>{{ sec.h }}</h2>
      <p v-for="(line, j) in String(sec.p).split('\n')" :key="j">{{ line }}</p>
    </section>
    <el-divider />
    <div class="footer-links">
      <router-link to="/policy/terms">{{ t('auth.terms') }}</router-link>
      <router-link to="/policy/privacy">{{ t('auth.privacy') }}</router-link>
      <router-link to="/policy/cookie">{{ t('auth.cookie') }}</router-link>
    </div>
  </el-card>
</template>

<style scoped>
.policy-card {
  width: min(760px, 100%);
  border-radius: var(--radius-sm) !important;
  margin: 0 auto;
  border: 1px solid var(--border-gray);
  background: var(--bg-elevated);
}
.policy-card :deep(.el-card__body) {
  padding: 18px 20px 22px;
}
.toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 10px;
  padding-bottom: 8px;
  border-bottom: 1px solid var(--border-gray);
}
h1 {
  margin: 0 0 8px;
  font-family: var(--font-display);
  font-size: 24px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--color-text-main);
}
.meta {
  color: var(--color-text-mute);
  font-size: 12px;
  margin: 0 0 20px;
  font-family: var(--font-mono);
  letter-spacing: 0.04em;
}
.sec { margin-bottom: 18px; }
.sec h2 {
  font-size: 14px;
  margin: 0 0 8px;
  color: var(--brand-deep);
  font-family: var(--font-display);
  letter-spacing: 0.06em;
  text-transform: uppercase;
}
.sec p {
  margin: 0 0 8px;
  line-height: 1.7;
  color: var(--color-text-sub);
  font-size: 14px;
  white-space: pre-wrap;
}
.footer-links {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  font-size: 12px;
  font-family: var(--font-mono);
  letter-spacing: 0.04em;
  text-transform: uppercase;
}
.footer-links a {
  color: var(--garage-led);
  text-decoration: none;
}
.footer-links a:hover { text-decoration: underline; }
.footer-links a.router-link-active {
  font-weight: 700;
  color: var(--brand-deep);
}
</style>
