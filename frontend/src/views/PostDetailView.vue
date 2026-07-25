<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import http from '../api/http'
import PostCard from '../components/PostCard.vue'
import CommentTree from '../components/CommentTree.vue'

const route = useRoute()
const { t } = useI18n()
const post = ref<any>(null)
const loading = ref(false)
const error = ref('')

async function load() {
  loading.value = true
  error.value = ''
  post.value = null
  try {
    const { data } = await http.get(`/posts/${route.params.id}`)
    post.value = data.data
  } catch (e: any) {
    error.value = e?.response?.data?.message || t('post.loadFailed')
    ElMessage.error(error.value)
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(() => route.params.id, load)
</script>

<template>
  <div v-loading="loading" class="detail">
    <el-empty v-if="!loading && error" :description="error" />
    <template v-else-if="post">
      <PostCard :post="post" @refresh="load" />
      <CommentTree class="comments" :post-id="post.id" :show-composer="true" />
    </template>
  </div>
</template>

<style scoped>
.detail {
  min-height: 200px;
  background: var(--bg-elevated);
}
.comments {
  margin-top: 0;
  border-top: 1px solid var(--border-gray);
}
</style>
