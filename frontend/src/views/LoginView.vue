<script setup lang="ts">
import { computed, onUnmounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ElMessage, type FormInstance, type FormRules } from 'element-plus'
import {
  ChatDotRound,
  Lock,
  Message,
  User,
  View,
  Hide,
  Promotion,
} from '@element-plus/icons-vue'
import { apiErrorMessage } from '../api/http'
import { useAuthStore } from '../stores/auth'
import { useBadgeStore } from '../stores/badge'
import { POLICY_ROUTES } from '../config/policies'

const { t, locale } = useI18n()
const auth = useAuthStore()
const badge = useBadgeStore()
const router = useRouter()
const route = useRoute()
const initialMode = (() => {
  const m = route.query.mode
  if (m === 'register') return 'register'
  if (m === 'forgot') return 'forgot'
  return 'login'
})()
const mode = ref<'login' | 'register' | 'forgot'>(initialMode)
const loading = ref(false)
const sendingCode = ref(false)
const cooldown = ref(0)
const showPwd = ref(false)
const showPwd2 = ref(false)
let cooldownTimer: ReturnType<typeof setInterval> | null = null
const formRef = ref<FormInstance>()

const form = reactive({
  login: '',
  password: '',
  name: '',
  username: '',
  email: '',
  email_code: '',
  password_confirmation: '',
  agree_policies: false,
})

const andWord = computed(() => (locale.value === 'en' ? ' and ' : '与'))

const highlights = computed(() => [
  { icon: Promotion, text: t('auth.highlightFeed') },
  { icon: ChatDotRound, text: t('auth.highlightTalk') },
  { icon: User, text: t('auth.highlightCommunity') },
])

const rules = computed<FormRules>(() => ({
  login: [{ required: true, message: t('auth.requireLogin'), trigger: 'blur' }],
  password: [{ required: true, message: t('auth.requirePassword'), trigger: 'blur' }],
  name: [{ required: true, message: t('auth.requireName'), trigger: 'blur' }],
  username: [{ required: true, message: t('auth.requireUsername'), trigger: 'blur' }],
  email: [
    { required: true, message: t('auth.requireEmail'), trigger: 'blur' },
    { type: 'email', message: t('auth.invalidEmail'), trigger: 'blur' },
  ],
  email_code: [
    {
      validator: (_r, v, cb) => {
        if ((mode.value === 'register' || mode.value === 'forgot') && (!v || String(v).length !== 6)) {
          cb(new Error(t('auth.requireEmailCode')))
        } else cb()
      },
      trigger: 'blur',
    },
  ],
  password_confirmation: [
    {
      validator: (_r, v, cb) => {
        if (mode.value === 'register' || mode.value === 'forgot') {
          if (!v) return cb(new Error(t('auth.requireConfirm')))
          if (v !== form.password) return cb(new Error(t('auth.requireConfirm')))
        }
        cb()
      },
      trigger: 'blur',
    },
  ],
  agree_policies: [
    {
      validator: (_r, v, cb) => {
        if (mode.value === 'register' && !v) cb(new Error(t('auth.requireAgree')))
        else cb()
      },
      trigger: 'change',
    },
  ],
}))

function setMode(next: 'login' | 'register' | 'forgot') {
  mode.value = next
  formRef.value?.clearValidate()
}

function startCooldown(seconds: number) {
  cooldown.value = seconds
  if (cooldownTimer) clearInterval(cooldownTimer)
  cooldownTimer = setInterval(() => {
    cooldown.value -= 1
    if (cooldown.value <= 0 && cooldownTimer) {
      clearInterval(cooldownTimer)
      cooldownTimer = null
      cooldown.value = 0
    }
  }, 1000)
}

async function sendCode() {
  if (!form.email) {
    ElMessage.warning(t('auth.requireEmail'))
    return
  }
  if (cooldown.value > 0 || sendingCode.value) return
  sendingCode.value = true
  try {
    if (mode.value === 'forgot') {
      const meta = await auth.sendPasswordResetCode(form.email)
      ElMessage.success(t('auth.codeSentGeneric'))
      startCooldown(meta?.cooldown ?? 60)
    } else {
      const meta = await auth.sendRegisterCode(form.email)
      ElMessage.success(t('auth.codeSent'))
      startCooldown(meta?.cooldown ?? 60)
    }
  } catch (e: any) {
    ElMessage.error(apiErrorMessage(e, t('auth.failed')))
  } finally {
    sendingCode.value = false
  }
}

async function submit() {
  await formRef.value?.validate().catch(() => Promise.reject())
  if (mode.value === 'register' && !form.agree_policies) {
    ElMessage.warning(t('auth.requireAgree'))
    return
  }
  loading.value = true
  try {
    if (mode.value === 'login') {
      await auth.login(form.login, form.password)
      badge.start()
      ElMessage.success(t('auth.loginSuccess'))
      router.push(typeof route.query.redirect === 'string' ? route.query.redirect : '/')
    } else if (mode.value === 'forgot') {
      await auth.resetPassword({
        email: form.email,
        email_code: form.email_code,
        password: form.password,
        password_confirmation: form.password_confirmation || form.password,
      })
      ElMessage.success(t('auth.resetSuccess'))
      form.password = ''
      form.password_confirmation = ''
      form.email_code = ''
      setMode('login')
      form.login = form.email
    } else {
      await auth.register({
        name: form.name,
        username: form.username,
        email: form.email,
        email_code: form.email_code,
        password: form.password,
        password_confirmation: form.password_confirmation || form.password,
        agree_policies: true,
      })
      badge.start()
      ElMessage.success(t('auth.registerSuccess'))
      router.push(typeof route.query.redirect === 'string' ? route.query.redirect : '/')
    }
  } catch (e: any) {
    ElMessage.error(apiErrorMessage(e, t('auth.failed')))
  } finally {
    loading.value = false
  }
}

onUnmounted(() => {
  if (cooldownTimer) clearInterval(cooldownTimer)
})
</script>

<template>
  <div class="auth-page">
    <div class="auth-shell">
      <!-- 左侧品牌面板 -->
      <aside class="brand-pane" aria-hidden="false">
        <div class="brand-glow" />
        <div class="brand-grid" />
        <div class="brand-inner">
          <div class="brand-mark">
            <img class="brand-logo" src="/images/logo_orange.png" :alt="t('app.name')" />
            <div class="brand-copy">
              <span class="brand-kicker">{{ t('auth.kicker') }}</span>
              <h1 class="brand-title">{{ t('app.name') }}</h1>
              <p class="brand-lead">{{ t('auth.heroLead') }}</p>
            </div>
          </div>

          <ul class="feature-list">
            <li v-for="(item, i) in highlights" :key="i">
              <span class="feature-ico">
                <el-icon :size="18"><component :is="item.icon" /></el-icon>
              </span>
              <span>{{ item.text }}</span>
            </li>
          </ul>

          <div class="brand-foot">
            <span class="speed-line" />
            <p>{{ t('auth.heroFoot') }}</p>
          </div>
        </div>
      </aside>

      <!-- 右侧表单 -->
      <section class="form-pane">
        <div class="form-card">
          <header class="form-head">
            <h2>
              {{
                mode === 'login'
                  ? t('auth.welcomeBack')
                  : mode === 'forgot'
                    ? t('auth.forgotTitle')
                    : t('auth.createAccount')
              }}
            </h2>
            <p>
              {{
                mode === 'login'
                  ? t('auth.loginHint')
                  : mode === 'forgot'
                    ? t('auth.forgotHint')
                    : t('auth.registerHint')
              }}
            </p>
          </header>

          <div v-if="mode !== 'forgot'" class="mode-tabs" role="tablist">
            <button
              type="button"
              role="tab"
              class="mode-tab"
              :class="{ active: mode === 'login' }"
              :aria-selected="mode === 'login'"
              @click="setMode('login')"
            >
              {{ t('auth.login') }}
            </button>
            <button
              type="button"
              role="tab"
              class="mode-tab"
              :class="{ active: mode === 'register' }"
              :aria-selected="mode === 'register'"
              @click="setMode('register')"
            >
              {{ t('auth.register') }}
            </button>
          </div>

          <el-form
            ref="formRef"
            class="auth-form"
            :model="form"
            :rules="rules"
            label-position="top"
            size="large"
            @submit.prevent
          >
            <template v-if="mode === 'login'">
              <el-form-item :label="t('auth.account')" prop="login">
                <el-input
                  v-model="form.login"
                  :placeholder="t('auth.accountPlaceholder')"
                  clearable
                  autocomplete="username"
                >
                  <template #prefix>
                    <el-icon class="in-ico"><User /></el-icon>
                  </template>
                </el-input>
              </el-form-item>
              <el-form-item :label="t('auth.password')" prop="password">
                <el-input
                  v-model="form.password"
                  :type="showPwd ? 'text' : 'password'"
                  :placeholder="t('auth.password')"
                  autocomplete="current-password"
                  @keyup.enter="submit"
                >
                  <template #prefix>
                    <el-icon class="in-ico"><Lock /></el-icon>
                  </template>
                  <template #suffix>
                    <button type="button" class="eye-btn" tabindex="-1" @click="showPwd = !showPwd">
                      <el-icon><View v-if="!showPwd" /><Hide v-else /></el-icon>
                    </button>
                  </template>
                </el-input>
              </el-form-item>
            </template>

            <template v-else-if="mode === 'register'">
              <div class="field-row">
                <el-form-item :label="t('auth.name')" prop="name">
                  <el-input v-model="form.name" :placeholder="t('auth.name')" clearable />
                </el-form-item>
                <el-form-item :label="t('auth.username')" prop="username">
                  <el-input
                    v-model="form.username"
                    :placeholder="t('auth.usernamePlaceholder')"
                    clearable
                  />
                </el-form-item>
              </div>
              <el-form-item :label="t('auth.email')" prop="email">
                <el-input
                  v-model="form.email"
                  :placeholder="t('auth.emailPlaceholder')"
                  clearable
                  autocomplete="email"
                >
                  <template #prefix>
                    <el-icon class="in-ico"><Message /></el-icon>
                  </template>
                </el-input>
              </el-form-item>
              <el-form-item :label="t('auth.emailCode')" prop="email_code">
                <div class="code-row">
                  <el-input
                    v-model="form.email_code"
                    :placeholder="t('auth.emailCodePlaceholder')"
                    maxlength="6"
                    clearable
                  />
                  <el-button
                    class="code-btn"
                    :loading="sendingCode"
                    :disabled="cooldown > 0"
                    @click="sendCode"
                  >
                    {{ cooldown > 0 ? t('auth.resendCode', { n: cooldown }) : t('auth.sendCode') }}
                  </el-button>
                </div>
              </el-form-item>
              <el-form-item :label="t('auth.password')" prop="password">
                <el-input
                  v-model="form.password"
                  :type="showPwd ? 'text' : 'password'"
                  :placeholder="t('auth.password')"
                  autocomplete="new-password"
                >
                  <template #prefix>
                    <el-icon class="in-ico"><Lock /></el-icon>
                  </template>
                  <template #suffix>
                    <button type="button" class="eye-btn" tabindex="-1" @click="showPwd = !showPwd">
                      <el-icon><View v-if="!showPwd" /><Hide v-else /></el-icon>
                    </button>
                  </template>
                </el-input>
              </el-form-item>
              <el-form-item :label="t('auth.confirmPassword')" prop="password_confirmation">
                <el-input
                  v-model="form.password_confirmation"
                  :type="showPwd2 ? 'text' : 'password'"
                  :placeholder="t('auth.confirmPassword')"
                  autocomplete="new-password"
                >
                  <template #prefix>
                    <el-icon class="in-ico"><Lock /></el-icon>
                  </template>
                  <template #suffix>
                    <button type="button" class="eye-btn" tabindex="-1" @click="showPwd2 = !showPwd2">
                      <el-icon><View v-if="!showPwd2" /><Hide v-else /></el-icon>
                    </button>
                  </template>
                </el-input>
              </el-form-item>
              <el-form-item prop="agree_policies" class="agree-item">
                <el-checkbox v-model="form.agree_policies">
                  <span class="agree-text">
                    {{ t('auth.agreePolicies') }}
                    <router-link :to="POLICY_ROUTES.terms">{{ t('auth.terms') }}</router-link>
                    {{ andWord }}
                    <router-link :to="POLICY_ROUTES.privacy">{{ t('auth.privacy') }}</router-link>
                    {{ andWord }}
                    <router-link :to="POLICY_ROUTES.cookie">{{ t('auth.cookie') }}</router-link>
                  </span>
                </el-checkbox>
              </el-form-item>
            </template>

            <template v-else-if="mode === 'forgot'">
              <el-form-item :label="t('auth.email')" prop="email">
                <el-input
                  v-model="form.email"
                  :placeholder="t('auth.emailPlaceholder')"
                  clearable
                  autocomplete="email"
                >
                  <template #prefix>
                    <el-icon class="in-ico"><Message /></el-icon>
                  </template>
                </el-input>
              </el-form-item>
              <el-form-item :label="t('auth.emailCode')" prop="email_code">
                <div class="code-row">
                  <el-input
                    v-model="form.email_code"
                    :placeholder="t('auth.emailCodePlaceholder')"
                    maxlength="6"
                    clearable
                  />
                  <el-button
                    class="code-btn"
                    :loading="sendingCode"
                    :disabled="cooldown > 0"
                    @click="sendCode"
                  >
                    {{
                      cooldown > 0
                        ? t('auth.resendCode', { n: cooldown })
                        : t('auth.sendResetCode')
                    }}
                  </el-button>
                </div>
              </el-form-item>
              <el-form-item :label="t('auth.password')" prop="password">
                <el-input
                  v-model="form.password"
                  :type="showPwd ? 'text' : 'password'"
                  :placeholder="t('auth.password')"
                  autocomplete="new-password"
                >
                  <template #prefix>
                    <el-icon class="in-ico"><Lock /></el-icon>
                  </template>
                  <template #suffix>
                    <button type="button" class="eye-btn" tabindex="-1" @click="showPwd = !showPwd">
                      <el-icon><View v-if="!showPwd" /><Hide v-else /></el-icon>
                    </button>
                  </template>
                </el-input>
              </el-form-item>
              <el-form-item :label="t('auth.confirmPassword')" prop="password_confirmation">
                <el-input
                  v-model="form.password_confirmation"
                  :type="showPwd2 ? 'text' : 'password'"
                  :placeholder="t('auth.confirmPassword')"
                  autocomplete="new-password"
                  @keyup.enter="submit"
                >
                  <template #prefix>
                    <el-icon class="in-ico"><Lock /></el-icon>
                  </template>
                  <template #suffix>
                    <button type="button" class="eye-btn" tabindex="-1" @click="showPwd2 = !showPwd2">
                      <el-icon><View v-if="!showPwd2" /><Hide v-else /></el-icon>
                    </button>
                  </template>
                </el-input>
              </el-form-item>
            </template>

            <el-button
              class="submit-btn"
              type="primary"
              size="large"
              :loading="loading"
              native-type="submit"
              @click="submit"
            >
              {{
                mode === 'login'
                  ? t('auth.login')
                  : mode === 'forgot'
                    ? t('auth.resetPassword')
                    : t('auth.register')
              }}
            </el-button>
          </el-form>

          <footer class="form-foot">
            <button
              v-if="mode === 'login'"
              type="button"
              class="ghost-link"
              @click="setMode('forgot')"
            >
              {{ t('auth.forgotPassword') }}
            </button>
            <button
              v-else-if="mode === 'forgot'"
              type="button"
              class="ghost-link"
              @click="setMode('login')"
            >
              {{ t('auth.backToLogin') }}
            </button>
            <button type="button" class="ghost-link" @click="router.push('/')">
              {{ t('auth.browseAsGuest') }}
            </button>
          </footer>
        </div>
      </section>
    </div>
  </div>
</template>

<style scoped>
.auth-page {
  min-height: 100vh;
  min-height: 100dvh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 28px 20px 36px;
  background:
    radial-gradient(1200px 600px at 12% -10%, rgba(255, 39, 0, 0.12), transparent 55%),
    radial-gradient(900px 500px at 90% 100%, rgba(29, 155, 240, 0.08), transparent 50%),
    var(--bg-page);
}

.auth-shell {
  width: min(1080px, 100%);
  min-height: min(680px, calc(100dvh - 64px));
  display: grid;
  grid-template-columns: 1.05fr 0.95fr;
  border-radius: var(--radius-sm);
  overflow: hidden;
  border: 1px solid color-mix(in srgb, var(--border-gray) 80%, transparent);
  background: var(--bg-card);
  box-shadow:
    0 1px 0 rgba(255, 255, 255, 0.04) inset,
    0 1px 0 rgba(18, 21, 26, 0.06);
}

/* —— 品牌侧 —— */
.brand-pane {
  position: relative;
  color: #fff;
  background:
    linear-gradient(155deg, #1a0a06 0%, #2b1008 38%, #120c0a 100%);
  overflow: hidden;
  isolation: isolate;
}

.brand-glow {
  position: absolute;
  inset: -20% -10% auto auto;
  width: 70%;
  height: 70%;
  background: radial-gradient(circle, rgba(255, 39, 0, 0.55), transparent 68%);
  filter: blur(8px);
  pointer-events: none;
  z-index: 0;
}

.brand-grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
  background-size: 28px 28px;
  mask-image: linear-gradient(180deg, rgba(0, 0, 0, 0.75), transparent 92%);
  z-index: 0;
  pointer-events: none;
}

.brand-inner {
  position: relative;
  z-index: 1;
  height: 100%;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 32px;
  padding: 40px 36px 32px;
}

.brand-mark {
  display: flex;
  flex-direction: column;
  gap: 22px;
}

.brand-logo {
  width: 56px;
  height: 56px;
  object-fit: contain;
  border-radius: var(--radius-md);
  background: rgba(255, 255, 255, 0.08);
  box-shadow: 0 8px 28px rgba(255, 39, 0, 0.25);
  padding: 6px;
}

.brand-kicker {
  display: inline-block;
  font-size: 12px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: rgba(255, 200, 180, 0.85);
  font-weight: 600;
  margin-bottom: 10px;
}

.brand-title {
  margin: 0;
  font-size: clamp(28px, 3.2vw, 38px);
  line-height: 1.15;
  font-weight: 800;
  letter-spacing: -0.03em;
}

.brand-lead {
  margin: 12px 0 0;
  max-width: 32ch;
  font-size: 15px;
  line-height: 1.65;
  color: rgba(255, 255, 255, 0.78);
}

.feature-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin: 0;
  padding: 0;
}

.feature-list li {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border-radius: var(--radius-md);
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.08);
  backdrop-filter: blur(8px);
  font-size: 14px;
  color: rgba(255, 255, 255, 0.9);
}

.feature-ico {
  width: 34px;
  height: 34px;
  border-radius: var(--radius-sm);
  display: grid;
  place-items: center;
  background: linear-gradient(145deg, #ff4d24, #ff2700);
  color: #fff;
  flex-shrink: 0;
  box-shadow: none;
}

.brand-foot {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.speed-line {
  display: block;
  height: 3px;
  width: 72px;
  border-radius: var(--radius-sm);
  background: linear-gradient(90deg, #ff2700, transparent);
}

.brand-foot p {
  margin: 0;
  font-size: 13px;
  color: rgba(255, 255, 255, 0.55);
  line-height: 1.5;
}

/* —— 表单侧 —— */
.form-pane {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 28px 22px;
  background: var(--bg-card);
}

.form-card {
  width: min(400px, 100%);
}

.form-head h2 {
  margin: 0;
  font-size: 24px;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: var(--color-text-main);
}

.form-head p {
  margin: 8px 0 0;
  font-size: 14px;
  color: var(--color-text-sub);
  line-height: 1.5;
}

.mode-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 4px;
  margin: 22px 0 20px;
  padding: 4px;
  border-radius: var(--radius-md);
  background: var(--bg-soft);
  border: 1px solid var(--border-gray);
}

.mode-tab {
  border: 0;
  background: transparent;
  color: var(--color-text-sub);
  font-size: 14px;
  font-weight: 600;
  padding: 10px 8px;
  border-radius: var(--radius-sm);
  cursor: pointer;
  transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
}

.mode-tab:hover {
  color: var(--color-text-main);
}

.mode-tab.active {
  background: var(--bg-card);
  color: var(--brand-deep);
  box-shadow: 0 2px 10px rgba(15, 20, 25, 0.08);
}

.auth-form :deep(.el-form-item__label) {
  font-weight: 600;
  color: var(--color-text-main);
  margin-bottom: 6px !important;
}

.auth-form :deep(.el-input__wrapper) {
  border-radius: var(--radius-md);
  padding-left: 12px;
  min-height: 44px;
  box-shadow: 0 0 0 1px var(--border-gray) inset;
  background: var(--bg-card);
  transition: box-shadow 0.15s ease;
}

.auth-form :deep(.el-input__wrapper:hover) {
  box-shadow: 0 0 0 1px color-mix(in srgb, var(--brand-deep) 35%, var(--border-gray)) inset;
}

.auth-form :deep(.el-input__wrapper.is-focus) {
  box-shadow: 0 0 0 1px var(--brand-deep) inset, 0 0 0 3px rgba(255, 39, 0, 0.12) !important;
}

.in-ico {
  color: var(--color-text-mute);
}

.eye-btn {
  border: 0;
  background: transparent;
  color: var(--color-text-mute);
  display: inline-flex;
  align-items: center;
  cursor: pointer;
  padding: 0 2px;
}

.eye-btn:hover {
  color: var(--color-text-main);
}

.field-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.code-row {
  display: flex;
  gap: 10px;
  width: 100%;
}

.code-row :deep(.el-input) {
  flex: 1;
}

.code-btn {
  flex-shrink: 0;
  min-width: 118px;
  border-radius: var(--radius-md) !important;
}

.agree-item {
  margin-bottom: 8px;
}

.agree-text {
  font-size: 13px;
  color: var(--color-text-sub);
  line-height: 1.5;
  white-space: normal;
}

.agree-text a {
  color: var(--brand-deep);
  font-weight: 600;
}

.agree-text a:hover {
  text-decoration: underline;
}

.submit-btn {
  width: 100%;
  margin-top: 8px;
  height: 48px !important;
  border-radius: var(--radius-md) !important;
  font-size: 16px !important;
  font-weight: 700 !important;
  letter-spacing: 0.02em;
  box-shadow: none;
}

.submit-btn:hover {
  filter: brightness(1.03);
}

.form-foot {
  display: flex;
  flex-wrap: wrap;
  gap: 12px 20px;
  justify-content: center;
  align-items: center;
  margin-top: 18px;
  text-align: center;
}

.ghost-link {
  border: 0;
  background: transparent;
  color: var(--color-text-sub);
  font-size: 13px;
  cursor: pointer;
  padding: 6px 10px;
  border-radius: var(--radius-sm);
}

.ghost-link:hover {
  color: var(--brand-deep);
  background: var(--bg-tint);
}

/* 暗色微调 */
:global(html[data-theme='dark']) .auth-shell {
  box-shadow: 0 1px 0 rgba(0,0,0,0.2);
  border-color: #38444d;
}

:global(html[data-theme='dark']) .mode-tab.active {
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.35);
}

/* 窄屏：品牌区收成顶栏条 */
@media (max-width: 900px) {
  .auth-page {
    padding: 16px 14px 24px;
    align-items: stretch;
  }

  .auth-shell {
    grid-template-columns: 1fr;
    min-height: auto;
    border-radius: var(--radius-sm);
  }

  .brand-pane {
    min-height: auto;
  }

  .brand-inner {
    gap: 18px;
    padding: 24px 22px 20px;
  }

  .feature-list {
    display: none;
  }

  .brand-foot {
    display: none;
  }

  .brand-lead {
    max-width: none;
    font-size: 14px;
  }

  .form-pane {
    padding: 8px 18px 28px;
  }

  .field-row {
    grid-template-columns: 1fr;
    gap: 0;
  }
}
</style>
