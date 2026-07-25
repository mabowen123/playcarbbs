<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import type { UploadUserFile } from 'element-plus'
import { Plus } from '@element-plus/icons-vue'
import http from '../api/http'
import { fetchUploadToken, uploadToQiniu } from '../api/media'

const { t } = useI18n()
const content = ref('')
const fileList = ref<UploadUserFile[]>([])
const videoFile = ref<File | null>(null)
const videoName = ref('')
const router = useRouter()
const loading = ref(false)

function onVideoChange(e: Event) {
  const input = e.target as HTMLInputElement
  const f = input.files?.[0]
  if (!f) return
  videoFile.value = f
  videoName.value = f.name
  input.value = ''
}

function clearVideo() {
  videoFile.value = null
  videoName.value = ''
}

async function submit() {
  loading.value = true
  try {
    const files = fileList.value.slice(0, 9).map((f) => f.raw).filter(Boolean) as File[]
    if (!content.value.trim() && !files.length && !videoFile.value) {
      ElMessage.warning(t('compose.empty'))
      return
    }

    const image_urls: string[] = []
    for (const file of files) {
      const ext = (file.name.split('.').pop() || 'jpg').toLowerCase().replace(/[^a-z0-9]/g, '') || 'jpg'
      const tokenInfo = await fetchUploadToken('image', ext)
      const key = await uploadToQiniu(file, tokenInfo)
      image_urls.push(key)
    }

    const video_urls: string[] = []
    if (videoFile.value) {
      const ext = (videoFile.value.name.split('.').pop() || 'mp4').toLowerCase().replace(/[^a-z0-9]/g, '') || 'mp4'
      const tokenInfo = await fetchUploadToken('video', ext)
      const key = await uploadToQiniu(videoFile.value, tokenInfo)
      video_urls.push(key)
    }

    await http.post('/posts', {
      content: content.value || null,
      image_urls: image_urls.length ? image_urls : undefined,
      video_urls: video_urls.length ? video_urls : undefined,
    })

    ElMessage.success(t('compose.success'))
    router.push('/u')
  } catch (e: any) {
    ElMessage.error(e?.message || e?.response?.data?.message || t('compose.failed'))
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <el-card shadow="never" class="compose-card">
    <template #header>
      <div class="head">
        <span>{{ t('compose.title') }}</span>
        <el-button type="primary" :loading="loading" @click="submit">{{ t('compose.publish') }}</el-button>
      </div>
    </template>
    <el-input
      v-model="content"
      type="textarea"
      :rows="6"
      maxlength="2000"
      show-word-limit
      :placeholder="t('compose.placeholder')"
    />
    <div class="media">
      <el-upload v-model:file-list="fileList" list-type="picture-card" :auto-upload="false" accept="image/*" :limit="9">
        <el-icon><Plus /></el-icon>
      </el-upload>
      <div class="video-row">
        <input type="file" accept="video/mp4,video/webm,video/quicktime" @change="onVideoChange" />
        <span v-if="videoName" class="vname">{{ videoName }} <button type="button" class="clr" @click="clearVideo">×</button></span>
      </div>
    </div>
  </el-card>
</template>

<style scoped>
.compose-card {
  background: var(--bg-elevated);
  color: var(--color-text-main);
  border-radius: var(--radius-sm) !important;
  border: 1px solid var(--border-gray);
}
.compose-card :deep(.el-card__body) { padding: 14px; }
.head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 10px;
  font-family: var(--font-display);
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  font-size: 14px;
}
.media { margin-top: 14px; }
.video-row {
  margin-top: 12px;
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
  color: var(--color-text-sub);
  font-size: 12px;
  font-family: var(--font-mono);
}
.vname {
  background: var(--bg-soft);
  border: 1px solid var(--border-gray);
  border-radius: var(--radius-xs);
  padding: 4px 8px;
  color: var(--color-text-main);
}
.clr {
  border: 0;
  background: transparent;
  color: var(--brand-deep);
  cursor: pointer;
  font-size: 16px;
  line-height: 1;
}
</style>
