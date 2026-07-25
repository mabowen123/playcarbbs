<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { setStoredLocale, type AppLocale } from '../i18n'

const props = withDefaults(
  defineProps<{
    /** default: 顶栏；compact: 更紧凑（如游客工具栏） */
    size?: 'default' | 'compact'
  }>(),
  { size: 'default' },
)

const { locale } = useI18n()

const code = computed<AppLocale>(() => {
  const v = String(locale.value || 'zh-CN')
  return v === 'en' || v.startsWith('en') ? 'en' : 'zh-CN'
})

/**
 * 固定文案，不走 t()：
 * 1) 避免语言包缺失时切换器自身空白
 * 2) compact 也显示完整「中文/EN」，避免「中」被当成截断字
 */
const options: { value: AppLocale; label: string; title: string }[] = [
  { value: 'zh-CN', label: '中文', title: '简体中文' },
  { value: 'en', label: 'EN', title: 'English' },
]

function setLocale(next: AppLocale) {
  if (String(locale.value) !== next) {
    locale.value = next
  }
  setStoredLocale(next)
  document.documentElement.lang = next === 'en' ? 'en' : 'zh-CN'
}
</script>

<template>
  <div
    class="lang-switch"
    :class="[props.size]"
    role="group"
    :aria-label="code === 'en' ? 'Language' : '语言'"
  >
    <button
      v-for="opt in options"
      :key="opt.value"
      type="button"
      class="lang-btn"
      :class="{ active: code === opt.value }"
      :title="opt.title"
      :aria-label="opt.title"
      :aria-pressed="code === opt.value"
      @click="setLocale(opt.value)"
    >
      <span class="lang-label">{{ opt.label }}</span>
    </button>
  </div>
</template>

<style scoped>
.lang-switch {
  display: inline-flex;
  align-items: center;
  padding: 2px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border-gray);
  background: var(--bg-soft);
  flex-shrink: 0;
  white-space: nowrap;
  vertical-align: middle;
  box-sizing: border-box;
}
.lang-btn {
  border: 0;
  background: transparent;
  color: var(--color-text-sub);
  font-size: 12px;
  font-weight: 600;
  line-height: 1.2;
  padding: 6px 10px;
  border-radius: var(--radius-sm);
  cursor: pointer;
  min-width: 40px;
  box-sizing: border-box;
  transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
}
.lang-label {
  display: inline-block;
  letter-spacing: 0.02em;
}
.lang-switch.compact .lang-btn {
  padding: 4px 8px;
  min-width: 36px;
  font-size: 12px;
}
.lang-btn.active {
  /* 不用 --color-white：暗色主题里它被改成深色底，导致选中态看不清 */
  background: var(--bg-card);
  color: var(--brand-deep, #ff2700);
  box-shadow: 0 1px 3px rgba(15, 20, 25, 0.12);
}
.lang-btn:hover:not(.active) {
  color: var(--color-text-main);
  background: color-mix(in srgb, var(--bg-card) 55%, transparent);
}
.lang-btn:focus-visible {
  outline: 2px solid color-mix(in srgb, var(--brand-deep) 55%, transparent);
  outline-offset: 1px;
}
</style>

<style>
/* 非 scoped：确保暗色主题选中态始终可读（不受 data-v 顺序影响） */
html[data-theme='dark'] .lang-switch {
  background: var(--bg-soft);
  border-color: var(--border-gray);
}
html[data-theme='dark'] .lang-switch .lang-btn.active {
  background: color-mix(in srgb, var(--brand-deep) 18%, var(--bg-elevated));
  color: #ff8a70;
  box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--brand-deep) 35%, transparent);
}
</style>
