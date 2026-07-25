import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      component: () => import('../views/LoginView.vue'),
      meta: { bare: true },
    },
    {
      path: '/policy/:slug(terms|privacy|cookie)',
      component: () => import('../views/PolicyView.vue'),
      meta: { bare: true },
    },
    // 公开浏览
    {
      path: '/',
      component: () => import('../views/HomeView.vue'),
    },
    {
      path: '/posts/:id',
      component: () => import('../views/PostDetailView.vue'),
    },
    {
      path: '/u',
      name: 'me',
      component: () => import('../views/ProfileView.vue'),
      meta: { auth: true },
    },
    {
      path: '/u/:username',
      name: 'user',
      component: () => import('../views/ProfileView.vue'),
    },
    {
      path: '/search',
      component: () => import('../views/SearchView.vue'),
    },
    {
      path: '/hot',
      component: () => import('../views/HotView.vue'),
    },
    {
      path: '/topics/:slug',
      component: () => import('../views/TopicView.vue'),
    },
    // 需登录
    {
      path: '/notifications',
      component: () => import('../views/NotificationsView.vue'),
      meta: { auth: true },
    },
    {
      path: '/messages',
      component: () => import('../views/MessagesView.vue'),
      meta: { auth: true },
    },
    {
      path: '/settings',
      component: () => import('../views/SettingsView.vue'),
      meta: { auth: true },
    },
    {
      path: '/compose',
      component: () => import('../views/ComposeView.vue'),
      meta: { auth: true },
    },
  ],
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach((to) => {
  const auth = useAuthStore()
  if (to.meta.auth && !auth.token) {
    return { path: '/login', query: { redirect: to.fullPath } }
  }
  if (to.path === '/login' && auth.token) {
    const r = typeof to.query.redirect === 'string' ? to.query.redirect : '/'
    return r
  }
  return true
})

export default router
