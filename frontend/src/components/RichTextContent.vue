<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { parseRichText } from '../utils/richText'

const props = withDefaults(
  defineProps<{
    text?: string | null
    /** 话题 name → slug，用于正文内 #话题# 跳转；无映射时仍尝试用 name */
    topicSlugByName?: Record<string, string>
    /** 点击 @ 或话题时是否阻止冒泡（列表卡片内需 true） */
    stopClick?: boolean
  }>(),
  { stopClick: true },
)

const router = useRouter()
const segments = computed(() => parseRichText(props.text))

function onMention(e: Event, username: string) {
  if (props.stopClick) e.stopPropagation()
  router.push(`/u/${encodeURIComponent(username)}`)
}

function onTopic(e: Event, name: string) {
  if (props.stopClick) e.stopPropagation()
  const key = name.trim()
  if (!key) return
  const slug = props.topicSlugByName?.[key] || props.topicSlugByName?.[key.toLowerCase()] || key
  router.push(`/topics/${encodeURIComponent(slug)}`)
}
</script>

<template>
  <span class="rich-text">
    <template v-for="(seg, i) in segments" :key="i">
      <a
        v-if="seg.type === 'mention'"
        class="rich-mention"
        href="#"
        role="link"
        :title="`@${seg.username}`"
        @click.prevent="onMention($event, seg.username)"
      >@{{ seg.username }}</a>
      <a
        v-else-if="seg.type === 'topic'"
        class="rich-topic"
        href="#"
        role="link"
        @click.prevent="onTopic($event, seg.name)"
      >#{{ seg.name }}#</a>
      <template v-else>{{ seg.text }}</template>
    </template>
  </span>
</template>

<style scoped>
.rich-text {
  white-space: pre-wrap;
  word-break: break-word;
}
.rich-mention {
  color: var(--garage-led);
  cursor: pointer;
  font-weight: 600;
  text-decoration: none;
}
.rich-topic {
  color: var(--brand-deep);
  cursor: pointer;
  font-weight: 600;
  font-family: var(--font-mono);
  font-size: 0.95em;
  text-decoration: none;
}
.rich-mention:hover,
.rich-topic:hover {
  text-decoration: underline;
}
</style>
