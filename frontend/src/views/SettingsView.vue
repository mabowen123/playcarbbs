<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { Plus } from '@element-plus/icons-vue'
import http from '../api/http'
import { fetchUploadToken, uploadToQiniu } from '../api/media'
import { useAuthStore } from '../stores/auth'
import UserAvatar from '../components/UserAvatar.vue'

const { t } = useI18n()
const auth = useAuthStore()

const username = ref('')
const name = ref('')
const bio = ref('')
const gender = ref<string>('secret')
const birthday = ref<string>('')
const location = ref('')

const avatarUrl = ref<string | null>(null)
const avatarPath = ref<string | null>(null)
const avatarPreview = ref<string | null>(null)

const coverUrl = ref<string | null>(null)
const coverPath = ref<string | null>(null)
const coverPreview = ref<string | null>(null)
const clearCover = ref(false)

const saving = ref(false)
const uploadingAvatar = ref(false)
const uploadingCover = ref(false)
const avatarInput = ref<HTMLInputElement | null>(null)
const coverInput = ref<HTMLInputElement | null>(null)

const genderOptions = computed(() => [
  { value: 'secret', label: t('settings.genderSecret') },
  { value: 'male', label: t('settings.genderMale') },
  { value: 'female', label: t('settings.genderFemale') },
  { value: 'other', label: t('settings.genderOther') },
])

const displayAvatar = computed(() => avatarPreview.value || avatarUrl.value || '')
const displayCover = computed(() => coverPreview.value || coverUrl.value || '')

onMounted(async () => {
  await auth.fetchMe()
  const u = auth.user
  username.value = u?.username || ''
  name.value = u?.name || ''
  bio.value = u?.bio || ''
  gender.value = u?.gender || 'secret'
  birthday.value = u?.birthday || ''
  location.value = u?.location || ''
  avatarUrl.value = u?.avatar_url || null
  coverUrl.value = u?.cover_url || null
  avatarPath.value = null
  coverPath.value = null
  clearCover.value = false
})

function pickAvatar() {
  avatarInput.value?.click()
}

function pickCover() {
  coverInput.value?.click()
}

async function uploadImage(file: File, kind: 'avatar' | 'cover') {
  if (!file.type.startsWith('image/')) {
    ElMessage.warning(t('settings.avatarType'))
    return null
  }
  const max = kind === 'cover' ? 8 * 1024 * 1024 : 5 * 1024 * 1024
  if (file.size > max) {
    ElMessage.warning(kind === 'cover' ? t('settings.coverTooLarge') : t('settings.avatarTooLarge'))
    return null
  }
  const ext = (file.name.split('.').pop() || 'jpg').toLowerCase().replace(/[^a-z0-9]/g, '') || 'jpg'
  const tokenInfo = await fetchUploadToken(kind, ext)
  const key = await uploadToQiniu(file, tokenInfo)
  return { key, publicUrl: tokenInfo.public_url as string }
}

async function onAvatarFile(e: Event) {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return

  avatarPreview.value = URL.createObjectURL(file)
  uploadingAvatar.value = true
  try {
    const res = await uploadImage(file, 'avatar')
    if (!res) {
      avatarPreview.value = null
      return
    }
    avatarPath.value = res.key
    avatarUrl.value = res.publicUrl || avatarPreview.value
    ElMessage.success(t('settings.avatarUploaded'))
  } catch (err: any) {
    avatarPreview.value = null
    ElMessage.error(err?.message || err?.response?.data?.message || t('settings.avatarFailed'))
  } finally {
    uploadingAvatar.value = false
  }
}

async function onCoverFile(e: Event) {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return

  coverPreview.value = URL.createObjectURL(file)
  uploadingCover.value = true
  clearCover.value = false
  try {
    const res = await uploadImage(file, 'cover')
    if (!res) {
      coverPreview.value = null
      return
    }
    coverPath.value = res.key
    coverUrl.value = res.publicUrl || coverPreview.value
    ElMessage.success(t('settings.coverUploaded'))
  } catch (err: any) {
    coverPreview.value = null
    ElMessage.error(err?.message || err?.response?.data?.message || t('settings.coverFailed'))
  } finally {
    uploadingCover.value = false
  }
}

function removeCover() {
  coverPath.value = null
  coverUrl.value = null
  if (coverPreview.value) {
    URL.revokeObjectURL(coverPreview.value)
    coverPreview.value = null
  }
  clearCover.value = true
}

async function save() {
  const un = username.value.trim()
  if (!/^[A-Za-z0-9_]{3,30}$/.test(un) || /^\d+$/.test(un)) {
    ElMessage.warning(t('settings.usernameInvalid'))
    return
  }

  saving.value = true
  try {
    const payload: Record<string, string | null> = {
      username: un,
      name: name.value,
      bio: bio.value,
      gender: gender.value || 'secret',
      location: location.value.trim() || null,
      birthday: birthday.value || null,
    }
    if (avatarPath.value) {
      payload.avatar_path = avatarPath.value
    }
    if (coverPath.value) {
      payload.cover_path = coverPath.value
    } else if (clearCover.value) {
      payload.cover_path = ''
    }

    const { data } = await http.post('/me', payload)
    auth.user = data.data
    username.value = data.data?.username || username.value
    avatarUrl.value = data.data?.avatar_url || avatarUrl.value
    coverUrl.value = data.data?.cover_url || null
    avatarPath.value = null
    coverPath.value = null
    clearCover.value = false
    if (avatarPreview.value) {
      URL.revokeObjectURL(avatarPreview.value)
      avatarPreview.value = null
    }
    if (coverPreview.value) {
      URL.revokeObjectURL(coverPreview.value)
      coverPreview.value = null
    }
    ElMessage.success(t('settings.saved'))
  } catch (e: any) {
    const msg =
      e?.response?.data?.message ||
      e?.response?.data?.errors?.username?.[0] ||
      e?.response?.data?.errors?.media?.[0] ||
      t('settings.failed')
    ElMessage.error(msg)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="settings">
    <div class="head">{{ t('settings.title') }}</div>
    <el-form label-position="top" class="form" @submit.prevent="save">
      <el-form-item :label="t('settings.cover')">
        <div class="cover-box" :style="displayCover ? { backgroundImage: `url(${displayCover})` } : undefined" @click="pickCover">
          <div class="cover-mask">
            <el-icon><Plus /></el-icon>
            <span>{{ uploadingCover ? t('settings.uploading') : t('settings.changeCover') }}</span>
          </div>
        </div>
        <div class="cover-actions">
          <el-button size="small" @click.stop="pickCover">{{ t('settings.changeCover') }}</el-button>
          <el-button size="small" text type="danger" :disabled="!displayCover && !clearCover" @click.stop="removeCover">
            {{ t('settings.removeCover') }}
          </el-button>
        </div>
        <p class="hint">{{ t('settings.coverHint') }}</p>
        <input
          ref="coverInput"
          type="file"
          accept="image/jpeg,image/png,image/webp,image/gif"
          class="hidden"
          @change="onCoverFile"
        />
      </el-form-item>

      <el-form-item :label="t('settings.avatar')">
        <div class="avatar-row">
          <div class="avatar-box" @click="pickAvatar">
            <UserAvatar :size="88" :src="displayAvatar" class="av" />
            <div class="avatar-mask">
              <el-icon><Plus /></el-icon>
              <span>{{ uploadingAvatar ? t('settings.uploading') : t('settings.changeAvatar') }}</span>
            </div>
          </div>
          <p class="hint">{{ t('settings.avatarHint') }}</p>
          <input
            ref="avatarInput"
            type="file"
            accept="image/jpeg,image/png,image/webp,image/gif"
            class="hidden"
            @change="onAvatarFile"
          />
        </div>
      </el-form-item>

      <el-form-item :label="t('settings.username')">
        <el-input v-model="username" maxlength="30" show-word-limit :placeholder="t('settings.usernameHint')" />
      </el-form-item>

      <el-form-item :label="t('settings.name')">
        <el-input v-model="name" maxlength="50" show-word-limit />
      </el-form-item>

      <el-form-item :label="t('settings.gender')">
        <el-radio-group v-model="gender">
          <el-radio-button v-for="opt in genderOptions" :key="opt.value" :value="opt.value">
            {{ opt.label }}
          </el-radio-button>
        </el-radio-group>
      </el-form-item>

      <el-form-item :label="t('settings.birthday')">
        <el-date-picker
          v-model="birthday"
          type="date"
          value-format="YYYY-MM-DD"
          :placeholder="t('settings.birthdayPlaceholder')"
          style="width: 100%"
          :disabled-date="(d: Date) => d.getTime() > Date.now()"
        />
      </el-form-item>

      <el-form-item :label="t('settings.location')">
        <el-input v-model="location" maxlength="100" show-word-limit :placeholder="t('settings.locationPlaceholder')" />
      </el-form-item>

      <el-form-item :label="t('settings.bio')">
        <el-input
          v-model="bio"
          type="textarea"
          :rows="4"
          maxlength="500"
          show-word-limit
          :placeholder="t('settings.bioPlaceholder')"
        />
      </el-form-item>

      <el-button
        type="primary"
        :loading="saving || uploadingAvatar || uploadingCover"
        @click="save"
      >
        {{ t('common.save') }}
      </el-button>
    </el-form>
  </div>
</template>

<style scoped>
.settings {
  background: var(--bg-elevated);
  min-height: 240px;
  padding: 14px;
}
.head {
  margin: 0 0 14px;
  padding: 0 0 10px 10px;
  border-bottom: 1px solid var(--border-gray);
  color: var(--color-text-main);
  font-family: var(--font-display);
  font-weight: 700;
  font-size: 16px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  box-shadow: inset var(--rail-w) 0 0 var(--brand-deep);
}
.cover-box {
  position: relative;
  width: 100%;
  height: 112px;
  border-radius: var(--radius-sm);
  overflow: hidden;
  cursor: pointer;
  background: linear-gradient(120deg, #2a3038 0%, var(--brand-deep) 55%, var(--brand-main) 100%);
  background-size: cover;
  background-position: center;
  border: 1px solid var(--border-gray);
}
.cover-box:hover .cover-mask { opacity: 1; }
.cover-mask {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  background: rgba(10, 12, 16, 0.55);
  color: #fff;
  font-size: 12px;
  font-family: var(--font-mono);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  opacity: 0;
  transition: opacity 0.15s;
}
.cover-actions { margin-top: 8px; display: flex; gap: 8px; flex-wrap: wrap; }
.avatar-row { width: 100%; }
.avatar-box {
  position: relative;
  width: 84px;
  height: 84px;
  border-radius: var(--radius-sm);
  overflow: hidden;
  cursor: pointer;
  border: 1px solid var(--border-gray);
}
.avatar-box:hover .avatar-mask { opacity: 1; }
.avatar-mask {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  background: rgba(10, 12, 16, 0.55);
  color: #fff;
  font-size: 10px;
  font-family: var(--font-mono);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  opacity: 0;
  transition: opacity 0.15s;
}
.hint {
  margin: 8px 0 0;
  color: var(--color-text-sub);
  font-size: 12px;
  font-family: var(--font-mono);
}
.hidden { display: none; }
.form :deep(.el-radio-button__inner) {
  padding: 8px 14px;
  border-radius: var(--radius-xs) !important;
  font-family: var(--font-mono);
  font-size: 12px;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}
.form :deep(.el-form-item__label) {
  font-family: var(--font-mono);
}
</style>
