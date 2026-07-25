# 11 — Vue3 用户端 SPA

## 状态

`已完成`

## 目标 / 非目标

**目标**

- 同仓 `frontend/`：Vue3 + Vite + TS + Pinia + Router
- **UI：Element Plus** + 微博式三栏加宽信息流
- **多语言**：`vue-i18n` zh-CN / en，Element locale 联动
- 页面：登录注册（邮箱+政策）、关注流、发现、热搜、话题、发帖/引用、帖详情（评论树）、用户主页、设置、通知、私信、搜索
- Axios 拦截器 Bearer；401 → 登录
- 通知约 20s 轮询；私信会话内约 3–5s
- 发帖媒体：**七牛直传**（`api/media.ts`），失败可回退 multipart

**非目标**

- SSR/Nuxt、原生 App

## 方案

### 目录

```
frontend/src/
  api/          # http, media, ...
  config/       # policies.ts
  i18n/
  stores/
  views/
  components/
  router/
```

### 环境

`VITE_API_BASE_URL=http://api.playcardbbs.test/api/v1`（三域名：前端 playcardbbs.test / API api.playcardbbs.test / 后台 admin.playcardbbs.test）

### 政策

`frontend/src/config/policies.ts` 三份外链；注册页 `el-checkbox` 必须勾选。

### UI

- Element Plus 中文/英文 locale
- 顶栏语言切换（热搜侧栏不再放第二入口），`localStorage` key `playcarbbs.locale`
- 三栏布局加宽信息流（避免轮播/卡片过小）

## 任务清单

- [x] scaffold Vite Vue TS
- [x] Element Plus + i18n
- [x] auth store + 路由守卫
- [x] 核心页面与组件
- [x] 政策勾选注册
- [x] 七牛直传发帖
- [x] 轮询
- [x] `npm run build` 通过
- [x] 更新文档

## 实现记录
- 2026-07-24：登录页 UI 重做——左右分栏品牌面板 + 表单卡、自定义 Tab、输入图标、游客入口；guest-shell 顶栏悬浮工具

- 2026-07-24：修复评论框不显示——`showComposer` 为 Boolean 时未传默认 false，现 withDefaults(true)

- 2026-07-24：修复点赞「自己的帖」误判——`isOwnPost` 改为比较 author.id 与 auth.user.id（双方均有值才判定），避免 username 缺失时 `undefined===undefined` 导致无法赞他人帖


- 2026-07-24：游客可浏览推荐流/帖详情/热搜/搜索/用户主页；发帖评论赞转关需登录
- 2026-07-24：政策条款为站内页 `/policy/terms|privacy|cookie`，注册内链不外跳


- 2026-07-24：SPA 主页面与 API 对接
- 2026-07-24：Element Plus、vue-i18n、政策链接、七牛上传
- 关键：`frontend/src/App.vue`、`views/*`、`api/media.ts`、`config/policies.ts`

### 与方案偏差

- 初稿未锁定 UI 库 → 采用 Element Plus
- 媒体改为七牛直传

## 测试与验收

- [x] 主路径页面可构建
- [x] token localStorage
- [ ] 生产域 CORS 与真实七牛手测

## 风险 / 后续

- 评论无限嵌套 UI 懒加载可继续打磨
- 视频上传 UI 与进度条

## 实现记录（主页布局对齐改装站 · 2026-07-24）
- 参考：http://playcarbbs.ronghui.wang/cn/modification.php 与 `cn/css/style.css` PC 栅格
- 三栏：`page-wrap` 1248 / 左 250 / 中 600（双边框）/ 右 350
- 中栏顶搜索改为胶囊 `top-search-box`；右栏热搜双 Tab + 推荐用户 + 站内政策链接
- 发帖区 `publishing-box` 工具栏/按钮风格对齐改装站
- 补全 `guest.welcomeShort`；导航文案缩短
- 关键文件：`frontend/src/App.vue`、`style.css`、`views/HomeView.vue`、`i18n/locales/*`

## 实现记录（i18n 热搜/语言 · 2026-07-24）
- 问题：右侧热搜 Tab 使用 `t('hot.posts')` / `t('hot.topics')`，locale 仅有 `hot.topic`，切换语言显示 key 或空白
- 修复：中英文补 `hot.posts`、`hot.topics`；语言 chip 展示 `common.language · 当前语言`
- 同步补 `comment.showReplies|hideReplies|loadRepliesFailed`

## 实现记录（视频/评论/资料/通知 · 2026-07-24）
- Home 发帖：图片 + 视频选择；`video_urls` 走七牛 kind=video
- PostCard：图/视频分开展示，`<video controls>`
- CommentTree：顶级默认；`parent_id` 懒加载子回复；游客可浏览
- Profile：封面条 + 统计；Notifications：已读后 `badge.poll()` 清角标
- 热搜 Tab i18n：`hot.posts` / `hot.topics`

## 实现记录（流/引用/设置/私信 · 2026-07-24）
- Feed：`cursor` +「加载更多」拼接列表
- PostCard：引用对话框 → `POST /posts/{id}/quote`
- `/settings`：改昵称/简介 → `POST /me`
- Messages：双栏气泡 + 5s 轮询 + badge 同步

### 实现记录（2026-07-24 i18n 修复）
- 热搜右侧语言：`el-select` 绑定 `localeCode`（`zh-CN`/`en`），避免模板里 `locale === 'en'` 比较不稳
- 顶栏搜索框旁增加语言选择，`<1180px` 隐藏右侧栏时仍可切换
- `setStoredLocale` / `getStoredLocale` 对 localStorage 异常做 try/catch

## 实现记录（API 信封适配 · 2026-07-24）

- `frontend/src/api/http.ts`：识别 `code`；非 0 reject；401 清 token；兼容 `message`/`errors`
- 导出 `apiErrorMessage` 供业务文案



## 实现记录（首页 Tab · 2026-07-24）
- 首页默认 Tab 为 **推荐**（explore），不再登录后默认关注
- 发帖成功后停留在推荐 Tab
- 不能给自己点赞（前后端一致）
- 侧栏推荐用户排除自己

### 实现记录（2026-07-24 无限滚动）
- `HomeView`：`IntersectionObserver` 触底加载 + 保留「加载更多」按钮
- 语言：仅顶栏 / 游客工具栏 `LangSwitcher` + `localeCode`

## 实现记录（热搜旁语言切换 · 2026-07-24）
- 问题：热搜榜边上多语言控件显示异常 / 曾迁到顶栏后侧栏缺失；`el-select` 依赖 i18n 标签时偶发空白
- 方案：`frontend/src/components/LangSwitcher.vue` 固定「中文 / EN」按钮组，不依赖 `t()`；挂载于顶栏与热搜 `block-title`
- 文案：`hot.refresh` 中文改为「刷新」


### 实现记录

- 2026-07-24：全站 CSS 变量扩展（`--bg-tint`/`--nav-blur-bg`/`--bubble-*` 等）与暗色 Element 映射；清扫 Home/消息/通知/主页/评论/帖卡硬编码；Compose 支持 `video_urls` 七牛直传。

## 实现记录（探索热度提示 · 2026-07-24）
- `HomeView` 探索 Tab 下展示 `home.exploreHeat` + `home.exploreHint`（近 7 日互动热度排序）
- i18n：zh-CN / en

## 实现记录（热搜旁语言切换 UI · 2026-07-24）

- **问题**：侧栏 compact 模式用「中」缩写，暗色下选中态用 `--color-white`（暗色里被映射成深色底）导致看不清，像显示残缺。
- **修复**：
  - `LangSwitcher` compact/default 均完整显示「中文 / EN」
  - 选中态改用 `bg-card` / 暗色 brand tint，不用 `--color-white` 当底
  - 全局暗色样式确保侧栏与顶栏一致可读
  - `i18n/normalizeLocale` 兼容 `zh`/`zh_CN`/`en-US` 等历史值
  - 热搜 `block-title-actions` 防挤压
- 文件：`frontend/src/components/LangSwitcher.vue`、`frontend/src/i18n/index.ts`、`frontend/src/App.vue`

## 实现记录（移除热搜旁语言 · 2026-07-24）
- **问题**：热搜榜标题旁与顶栏均有 `LangSwitcher`，冗余
- **处理**：去掉 `sidebar-right` 热搜 `block-title` 内切换器，仅保留顶栏与游客工具栏
- 文件：`frontend/src/App.vue`

## 实现记录 — 硬核论坛全站皮肤（2026-07-24）

- 状态切片：显示层视觉统一（非新功能 API）
- 方向：硬核论坛（密、mono、小圆角），非日间车展/霓虹
- 关键：`frontend/src/style.css`、`App.vue`、`components/*`、`views/*`、`index.html`（Google Fonts）
- 验收：浅色下首页/详情/登录/热搜/私信/通知/主页/搜索/设置/话题整齐一致；Element 控件圆角与 token 一致

## 实现记录 — 私信 / 评论展示（2026-07-24）

- `MessagesView`：硬核双栏会话台
- `CommentTree` + `CommentNode`：统一递归节点，避免多层模板分叉；深回复扁平化

## 实现记录（移除侧栏/底栏搜索入口 · 2026-07-24）
- **问题**：顶栏已有搜索，左侧导航与移动端 tabbar 的「搜索」重复
- **处理**：去掉 `sidebar-left` 与 `mobile-tabbar` 搜索项；保留顶栏搜索框与 `/search` 路由页
- 文件：`frontend/src/App.vue`

## 实现记录（顶栏搜索建议下拉 · 2026-07-24）
- 输入 debounce 后请求 `GET /search`，下拉分组展示相关帖子 / 用户 / 话题（各最多 5 条）
- 分区标题与「查看全部结果」进入 `/search`；条目直达详情/主页/话题
- 文件：`frontend/src/App.vue`、i18n zh-CN/en

## 实现记录（搜索页去掉内嵌搜索栏 · 2026-07-24）
- `SearchView` 仅展示结果标题与用户/话题/帖子列表；关键词改由顶栏搜索驱动 `?q=`
- 监听 `route.query.q` 即时刷新；无关键词时提示使用顶栏
