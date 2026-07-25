<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { DEFAULT_AVATAR_URL, resolveAvatarUrl } from '../utils/avatar'

const props = withDefaults(
  defineProps<{
    src?: string | null
    size?: number
    class?: string | Record<string, boolean> | Array<string | Record<string, boolean>>
  }>(),
  {
    src: null,
    size: 40,
  },
)

const emit = defineEmits<{
  click: [e: MouseEvent]
}>()

const broken = ref(false)

watch(
  () => props.src,
  () => {
    broken.value = false
  },
)

const imgSrc = computed(() => (broken.value ? DEFAULT_AVATAR_URL : resolveAvatarUrl(props.src)))

function onError() {
  broken.value = true
}
</script>

<template>
  <el-avatar
    :size="size"
    :src="imgSrc"
    :class="props.class"
    @click="emit('click', $event)"
    @error="onError"
  />
</template>
