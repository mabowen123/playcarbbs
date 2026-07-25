import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import AutoImport from 'unplugin-auto-import/vite'
import Components from 'unplugin-vue-components/vite'
import { ElementPlusResolver } from 'unplugin-vue-components/resolvers'

export default defineConfig({
  plugins: [
    vue(),
    AutoImport({
      imports: ['vue', 'vue-router', 'pinia', 'vue-i18n'],
      resolvers: [
        ElementPlusResolver({
          importStyle: 'css',
        }),
      ],
      dts: 'src/auto-imports.d.ts',
      // ElMessage / ElLoading 等 API
      vueTemplate: true,
    }),
    Components({
      resolvers: [
        ElementPlusResolver({
          importStyle: 'css',
        }),
      ],
      dts: 'src/components.d.ts',
    }),
  ],
  build: {
    // 首包拆分后仍可能接近阈值；略放宽避免误报淹没真实问题
    chunkSizeWarningLimit: 700,
    rollupOptions: {
      output: {
        manualChunks(id) {
          if (!id.includes('node_modules')) return
          if (id.includes('element-plus')) return 'element-plus'
          if (id.includes('@element-plus/icons-vue')) return 'element-icons'
          if (id.includes('vue-router') || id.includes('pinia') || id.includes('vue-i18n')) {
            return 'vue-vendor'
          }
          if (id.includes('/vue/') || id.endsWith('\\vue\\') || id.includes('node_modules/vue')) {
            return 'vue-core'
          }
          if (id.includes('axios')) return 'axios'
        },
      },
    },
  },
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    proxy: {
      '/api': {
        target: 'http://127.0.0.1',
        changeOrigin: true,
        headers: {
          Host: 'api.playcardbbs.test',
        },
      },
    },
  },
})
