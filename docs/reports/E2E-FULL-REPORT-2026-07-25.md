# PlayCarBBS 全站联调 / 治理 / 修复汇总报告

- **日期**：2026-07-25（含 2026-07-24 联调延续）
- **项目**：玩车社区 / PlayCarBBS（Laravel API + Filament + Vue3 SPA）
- **环境**：本机 Docker（`nginx` / `php84` / `mysql` / `redis`）+ Vite `0.0.0.0:5173`
- **三域名**：
  - 前台 SPA：`http://playcardbbs.test`（dist）/ 开发：`http://192.168.1.88:5173` 或 `http://127.0.0.1:5173`
  - API：`http://api.playcardbbs.test/api/v1`
  - 后台：`http://admin.playcardbbs.test`（Filament 根路径，登录 `/login`）
- **原则**：不主动全量 `docker compose up`；不提交七牛 SK；真七牛仅抽测；压量数据以 Seeder/API 为主

---

## 1. 测试账号与数据规模

| 角色 | 账号 | 密码 | 说明 |
|------|------|------|------|
| C 端 A | `e2e_a` / `e2e_a@example.com` | `password` | 主发帖、被关注、被 @ |
| C 端 B | `e2e_b` | `password` | 关注、赞评转、私信、浏览器主测 |
| C 端 C | `e2e_c` | `password` | 辅助互动 |
| 治理夹具 | `e2e_mod` | `password` | 封禁闭环专用（测后保持禁用） |
| 后台 | `admin@example.com` | `password` | Filament 超级管理员 |

**库量级（联调期抽样）**

| 表/实体 | 约数量 |
|---------|--------|
| users | 104 → 105（含 e2e_mod） |
| posts | ~10,317+ |
| comments | ~16,716 |
| likes | ~35,000+ |
| topics | 41 → 43+ |
| messages | ~174 |
| conversations | ~23 |

压量：`MassLoadSeeder`（约 100 用户 × 大量帖/图/视频占位、评赞、DM），**未**对 100×100 真实文件上云。

---

## 2. 环境门禁结果

| 检查项 | 操作 | 结果 |
|--------|------|------|
| API health | `GET /api/v1/health` | **200** `status=ok` |
| 前台 SPA | `GET http://playcardbbs.test/` | **200** |
| 后台登录页 | `GET http://admin.playcardbbs.test/login` | **200** 标题「登录 - 玩车社区 · 运营台」 |
| Vite 开发服 | `127.0.0.1:5173` / LAN IP | **200**（沙箱无网时需 escalate） |
| hosts | `playcardbbs.test` / `api.` / `admin.` → 127.0.0.1 | 已配置 |
| 后台未登录资源 | `/members` 等 | **302** 跳登录（符合预期） |

---

## 3. C 端 API 主路径测试

### 3.1 认证与基础

| 用例 | 操作 | 结果 |
|------|------|------|
| 登录 | `POST /auth/login` 字段 `login`+`password` | **成功**，返回 Bearer token |
| 禁用用户登录 | `e2e_mod` 禁用后登录 | **403** 文案「账号已被禁用」 |
| Feature 套件 | `php artisan test --filter=SocialFlow` | **25 passed / 165 assertions** |

### 3.2 发帖 / 话题 / @

| 用例 | 操作 | 结果 |
|------|------|------|
| 纯文 + `#话题#` + `@用户` | A 发：`今日联调帖 #玩车日常# @e2e_b ... #热门话题#` | **成功**，帖 ID 如 `10317` |
| 字段名 | 正文必须 `content`（非 `body`） | 误用 `body` 时 **422**「正文、图片或视频至少填一项」 |
| 热搜重算 | `php artisan topics:recompute-hot` | 43 话题重算；侧栏热度有差异（如 `#PlayCarBBS` 88） |

### 3.3 关注 / 赞 / 评 / 转 / 引用

| 用例 | 操作 | 结果 |
|------|------|------|
| 关注 | B → `POST /users/e2e_a/follow` | **已关注** |
| 点赞 | B → `POST /posts/{id}/like` | **已点赞** |
| 一级评论 | B → `POST .../comments` `content` | **成功**（如 16715） |
| 二级回复 | A → `parent_id` 指向一级 | **成功**（如 16716） |
| 纯转发 | `POST /posts/{id}/repost` | **成功** |
| 引用 | `POST /posts/{id}/quote` + content | **成功**（如 10318） |
| 关注流排除自己 | Feature + 产品逻辑 | 测试覆盖：feed 不含自己、不能赞自己 |

### 3.4 私信 / 通知 / 搜索

| 用例 | 操作 | 结果 |
|------|------|------|
| 开会话 | `POST /conversations` `username` | **成功** |
| 会话列表 last_message | `GET /conversations` | **有 last_message**（如 `hi from A`）；曾缺字段已修 |
| 浏览器发私信 | e2e_b 打开会话 → 发送「浏览器联调私信 …」 | **线程可见**；后台私信列表可见 ID 174 |
| 通知 | A `GET /notifications` | **有数据**（mentioned / commented 等） |
| 搜索 | `GET /search?q=玩车` | **结构** users/posts/topics；前端搜索页有话题+帖 |

### 3.5 七牛 / 媒体

| 用例 | 操作 | 结果 |
|------|------|------|
| upload-token 图 | `POST /media/upload-token` type=image | **code=0**，含 token/key/upload_url/domain/public_url |
| 历史抽测 CDN 图 | 直传后访问 CDN | 可读（例：`.../posts/2/2026/07/....jpg`） |
| 历史抽测 CDN 视频 | 入库 `media_type=video` | 可播（例：`.../videos/2/2026/07/....mp4`） |
| 100 用户×100 真文件上云 | — | **未做**（成本/耗时；压量用占位 URL） |

### 3.6 Home vs Compose 发帖能力

| 入口 | 图 | 视频 | 结论 |
|------|----|------|------|
| `HomeView` 发帖条 | 多图 + 七牛 | 有 | 完整 |
| `ComposeView` | 多图（≤9）+ 七牛 | **有**（file + 上传） | **已对齐**（非「仅图」旧结论） |

---

## 4. C 端浏览器 UI 测试

**方式**：Codex 内置浏览器 + Playwright；主账号 **e2e_b**；主题 **light → dark**。

| 页面 | 路径 | 结果 |
|------|------|------|
| 首页 Feed | `/` | 有压量帖/联调帖；发帖区/Tab 正常 |
| 热搜 | `/hot` | 话题榜 + 热帖 Tab；热度展示 |
| 通知 | `/notifications` | 回复/提及列表；未读角标曾见「2」 |
| 私信 | `/messages` | 侧栏预览 `hi from A`；点开线程后可发消息 |
| 设置 | `/settings` | 资料表单可展示（注意：文案中的 `/500` 易被误判为 HTTP 500） |
| 用户主页 | `/u/e2e_a` | 关注态「已关注」、私信入口、微博列表含七牛图/视频帖 |
| 搜索 | `/search?q=玩车` | 话题 #玩车日常# + 帖结果 |
| 登录 | `/login` | 已登录时重定向首页 |

### 日夜模式

| 检查 | 操作 | 结果 |
|------|------|------|
| 切换 | 顶栏 `title=夜间模式` 按钮 | `data-theme=dark`，body `rgb(12,14,17)` / 字 `rgb(230,234,238)` |
| 暗色关键页 | 首页/热搜/通知/私信/设置/主页/搜索 | **无白屏**；正文与背景对比度可辨 |
| localStorage | `playcarbbs.theme` | 设计支持持久化（按钮切换链路可用） |
| Element 暗色补丁 | 见修复节 | drawer/message/notification/tabs 等已补 |

**遗留（非阻塞主路径）**：部分品牌按钮/视频底仍用 `#fff`/`#000`（有意）；像素级全页与所有弹层未穷尽。

---

## 5. 后台 Filament 测试

### 5.1 导航与列表（已登录会话）

| 路径 | 结果 | 备注 |
|------|------|------|
| `/` 大盘 | **正常** | 会员 104、帖 ~10317、评论 ~16716、互动热度近 7 日 **51720**、今日赞/评/私信有数 |
| `/members` | **正常** 104 条 | 启用列显示「是」 |
| `/posts` | **正常** ~10318 条 | 有下架操作入口 |
| `/comments` | **正常** ~16716 条 | 有隐藏操作入口 |
| `/topics` | **正常** 43 条 | 拉黑列「否」；**无裸 i18n key** |
| `/conversations` | **正常** 23 条 | 可见 e2e_a↔e2e_b |
| `/messages` | **正常** 174 条 | 可见浏览器联调私信 |
| `/staff-users` | **正常** 1 条 admin | |
| `/roles` | **正常** 4 角色 | 系统列「是」 |

### 5.2 详情 / 编辑 / 创建

| 路径 | 结果 |
|------|------|
| `/members/{id}/edit` | 表单正常；禁用说明文案正确 |
| `/posts/{id}/edit` | 正文只读；下架/删除动作存在 |
| `/comments/{id}/edit` | **正常**（注意：无 `/comments/{id}` 裸路径，需 **`/edit`**） |
| `/topics/{id}/edit` | 拉黑/取消拉黑 |
| `/conversations/{id}` | 会话详情 + 消息列表 |
| `/messages/{id}` | 私信详情 |
| `/roles/{id}/edit` | 权限勾选 |
| `/staff-users/{id}/edit` | 正常 |
| `/topics/create` | 创建表单正常 |
| `/posts/create` | **403 Forbidden**（策略：后台不造帖，符合设计） |

### 5.3 大盘指标语义

| 指标 | 说明 | 结果 |
|------|------|------|
| 互动热度 | 原为「今日赞+评」，压量在昨日时显示 0 易误解 | **已改近 7 日赞+评**，描述保留今日 |
| 话题/私信 | 开放话题数 + 今日/近 7 日私信 | 正常 |
| 卡片跳转 | 曾写死 `/admin/members` | **已改 Resource::getUrl**（根路径后台） |
| 布尔列 | 曾裸 key `filament-tables::table.columns.icon.boolean.*` | **已中文化「是/否」** |

---

## 6. 后台治理 → C 端闭环（重点）

> 模拟运营台「下架 / 隐藏 / 拉黑 / 禁用 / 删除」后，验证 C 端 API 行为。  
> 夹具：`e2e_mod`、帖 `10319`、评 `16717`、话题 `governance-test`（#治理测试#）。

| 治理动作 | 后台/数据操作 | C 端验证 | 结果 |
|----------|---------------|----------|------|
| **帖子下架** | `posts.status = hidden` | 游客/他人 `GET /posts/{id}` | **404** 资源不存在；explore **不含**该帖；`published` scope 不可见 |
| **作者看下架帖** | 另帖 `10320` 下架后 | 作者 Bearer 访问 | **code=0**，可见 `status=hidden`；他人/游客 **404** |
| **帖子删除** | Eloquent `delete`（软删策略依模型） | 作者再取 | **404** |
| **评论隐藏** | `comments.status = hidden` | `GET /posts/{id}/comments` | 列表**不含**隐藏评论 ID |
| **话题拉黑** | `topics.is_blocked = true` | `GET /topics/{slug}` | **404**；热搜列表**不含**该话题 |
| **会员禁用** | `users.is_active = false` | 登录 | **403**「账号已被禁用」 |
| | | `GET /users/{username}` | **404** |
| | | 搜索用户 | **不出现** |
| | | 开私信目标 | 控制器要求 `is_active=true`（inactive 不可作对方） |

**结论**：治理状态与 C 端读模型**一致**，主路径安全（外人看不到下架内容；禁用用户无法登录与被搜到）。

**后台 UI 动作入口（已确认文案与按钮存在）**

- 帖：列表/编辑「下架」「删除」
- 评：列表/编辑「隐藏」「删除」
- 话题：列表/编辑「拉黑」「取消拉黑」
- 会员：列表「禁用」；表单「启用」开关
- 运营账号：禁用（不可禁用当前登录）

---

## 7. 自动化回归

| 命令 | 结果 |
|------|------|
| `php artisan test --filter=SocialFlow` | **25 passed**（注册登录、发帖关注、赞评转、引用、视频 URL、feed 热度、禁用登录、隐藏帖、私信权限、通知、搜索、upload-token 限流等） |

---

## 8. 问题清单与修复记录

### 8.1 已修复

| # | 问题 | 修复 | 涉及文件/位置 |
|---|------|------|----------------|
| 1 | 评论资源 `likes_count`/`replies_count` 可能 null | CreateComment/Resource 默认 0 | `CommentResource`、`CreateComment` |
| 2 | 私信会话列表无 `last_message`，侧栏假「暂无消息」 | Controller 预加载 + Resource 字段 | `MessageController`、`ConversationResource` |
| 3 | Vite 仅本机环回难测 | `host: 0.0.0.0` | `frontend/vite.config.ts` |
| 4 | 开发 API 跨域/代理 | `VITE_API_BASE_URL=/api/v1` | `frontend/.env*` |
| 5 | 三域名/后台 path | Filament `path('')` + `ADMIN_DOMAIN`；nginx 分站 | 配置与 `AdminPanelProvider` |
| 6 | Filament 布尔列裸翻译 key | 发布 zh_CN `columns.icon.boolean` | `lang/vendor/filament-tables/zh_CN/table.php` |
| 7 | 大盘链接仍 `/admin/...` | `*Resource::getUrl('index')` | `CommunityHealthStats.php` |
| 8 | 互动热度「今日 0」误导 | 主指标改为近 7 日赞+评 | 同上 |
| 9 | 暗色 EP 组件不完整 | 补 drawer/message/notification/tabs 等 | `frontend/src/style.css` |
| 10 | PostCard hover 浅色 fallback | 去掉 `#fafafa` | `PostCard.vue` |

### 8.2 已验证非缺陷 / 设计如此

| 现象 | 说明 |
|------|------|
| 热搜多话题热度同为 84 | 压量均匀 + `hot_score` 近 24h 计数；重算后正常 |
| 后台 `/posts/create` 403 | 运营不从前台发帖入口造数 |
| `/comments/{id}` 无页面 | 正确路径 `/comments/{id}/edit` |
| 设置页误报 500 | 文案含字数「/ 500」，检测正则误伤 |

### 8.3 遗留 / 未做全量

| 项 | 状态 |
|----|------|
| 真七牛 100 用户×100 图视频上云 | 不做（占位+抽测） |
| Filament 每一按钮 Livewire 点击穷尽 | 列表/编辑已扫；单条「下架」按钮点击可用数据层等价验证 |
| 日夜像素级 + 全部弹层 | 关键路径已过；细部可继续 |
| 邮件真实验证码注册 | 默认跳过（Seeder/测试伪造） |
| 评论列表「详情」若链到无 `/edit` 的 URL | 需产品确认链接生成（编辑页本身可用） |

---

## 9. 文档同步

| 文档 | 更新 |
|------|------|
| `docs/CHANGELOG-SPEC.md` | 2026-07-25 联调修复条目 |
| `docs/PROGRESS.md` | 2026-07-25 联调续 |
| `docs/modules/08-messages.md` | 此前 last_message 相关 |
| **本报告** | `docs/reports/E2E-FULL-REPORT-2026-07-25.md` |

---

## 10. 操作时间线（简表）

1. 恢复/确认三域名与 API、Vite、后台可达  
2. API 多用户社交主路径 + SocialFlow 25  
3. 七牛 token / 历史 CDN 抽测  
4. 浏览器 e2e_b：Feed / 热搜 / 通知 / 私信发送 / 主页 / 搜索 / 暗色  
5. 修 Filament i18n、大盘 URL/热度、暗色 token  
6. 后台全资源列表 + 编辑页巡检  
7. 治理闭环：下架/隐藏/拉黑/禁用/删除 → C 端 403/404/不可搜  
8. 输出本汇总报告  

---

## 11. 结论

- **主路径可用**：登录、发帖（文/图/视频能力入口）、关注、赞评转引用、私信、通知、搜索、热搜、个人页。  
- **后台可用**：大盘数字与库一致量级；资源列表/编辑正常；布尔中文；治理动作与 C 端隔离**验证通过**。  
- **主题**：日/夜关键壳层与业务页对比度达标；EP 暗色补强已合入。  
- **质量门**：**SocialFlow 25 全绿**。  
- **未宣称「整站绝对穷尽」**：真文件压量上云、全部 Livewire 按钮点击、像素级 UI 仍可继续迭代。

---

## 12. 建议后续（可选）

1. 后台列表「详情」统一跳到 `.../edit` 或增加 View 页，避免 404。  
2. 运营大盘增加「近 24h 热帖 TOP」卡片，与话题热搜对齐。  
3. 对 `e2e_mod` / 治理夹具写 Feature 测试固化 403/404 矩阵。  
4. 需要时再跑一轮真图/真视频七牛（小批量）与 Compose 上传 UI 手测。

---

*报告生成：联调自动化 + 浏览器点测 + 治理数据层验证。密钥与七牛 SK 未写入本文。*

---

## 13. 续轮（2026-07-25 后续会话）— 补丁与复核

### 13.1 本轮完成的代码补丁

| 项 | 操作 | 结果 |
|----|------|------|
| 话题 i18n | `frontend/src/i18n/locales/zh-CN.ts` / `en.ts` 的 `topic` 块补全 `notFound` / `emptyPosts` | **已合入**。此前 `TopicView` 已引用键，文案缺失会导致界面显示 key 或空白 |
| 路由 `/compose` | `frontend/src/router/index.ts` 注册 `ComposeView` | **已存在**（前序会话） |
| `ComposeView` | 支持多图七牛 + 本地选视频上传 | **与 Home 能力对齐**（前序） |
| `TopicView` | `loadError` / 空帖态 / 不存在态 | **已存在** |
| 后台链接 | `ContentPresentation` + 大盘/表格 `Resource::getUrl` | **无错误 `/admin/` 前缀**（代码已确认） |
| 治理 Feature | `tests/Feature/Api/GovernanceModerationTest.php` | **5 用例**（下架帖作者可见/他人 404、隐藏评、拉黑话题、禁用用户、作者链接） |

### 13.2 本轮环境复核

| 检查 | 结果 | 说明 |
|------|------|------|
| 首次 escalate 门禁 | API health **ok**；Vite **200**；admin 登录页 **200**；docker 容器 `nginx/php84/mysql/redis` 在跑 | 成功 |
| 后续同会话大量 curl/docker | 沙箱间歇 **Operation not permitted / docker.sock denied** | 无法在本轮末段复跑完整 API 矩阵与 `php artisan test`；**不以本轮失败否定前序已绿结果** |
| 代码静态复核 | ContentPresentation / Widgets recordUrl / Compose 路由 / TopicView / i18n | **与报告第 5–7 节一致** |

### 13.3 前序已验收、本轮未再改写的主路径（摘要）

- **数据量**：~100 用户、~1 万帖、~1.6 万评、~3.5 万赞、~40+ 话题（`MassLoadSeeder`，媒体多为占位 URL，非 100×100 真上云）。
- **API 社交**：e2e_a/b/c 登录、发帖 `#话题#` `@用户`、关注、赞、多级评、repost/quote、私信、通知、搜索、热搜、upload-token。
- **七牛**：token 可达；图/视频 CDN 历史抽测可读；**未做**全量真文件压量上云。
- **浏览器**：e2e_b 点测 Feed/热搜/通知/私信/主页/搜索；日/夜壳层对比度可用。
- **后台**：大盘与 members/posts/comments/topics/conversations/messages/staff/roles 列表+编辑巡检；`/posts/create` **403** 符合设计。
- **治理闭环**：下架/隐藏/拉黑/禁用/删除 → C 端 404/403/不可搜；已 Feature 固化。

### 13.4 修复清单（全联调累计，含本轮）

1. 评论计数 null → 默认 0  
2. 会话列表 `last_message`  
3. Filament 布尔 i18n 是/否  
4. 大盘互动热度近 7 日；跳转去 `/admin/` 前缀  
5. 暗色 Element 补丁 + PostCard hover token  
6. Compose 视频与 Home 对齐 + `/compose` 路由  
7. TopicView 空态/错误态 + **i18n 键补全（本轮）**  
8. `GovernanceModerationTest` 5 测  

### 13.5 已知遗留 / 夹具

| 项 | 状态 |
|----|------|
| `e2e_mod` 禁用账号 | 可能仍禁用，作治理证据 |
| 话题 `governance-test` | 可能仍拉黑 |
| 真七牛 100×100 文件 | 不做 |
| Filament 每个 Livewire 按钮穷尽 | 未做 |
| 日夜像素级全页 | 未做 |
| 列表「详情」若指无 View 的 404 | 应用 `.../edit`（产品可选统一） |
| 本轮末段沙箱阻断 live 复跑 | 建议本机：`docker exec php84 php artisan test --filter=GovernanceModeration` 与 `SocialFlow` |

### 13.6 测试账号（勿提交密钥）

| 账号 | 密码 | 用途 |
|------|------|------|
| e2e_a / e2e_b / e2e_c | password | C 端多用户 |
| e2e_mod | password | 禁用夹具 |
| admin@example.com | password | 运营台 |

---

## 14. 交付物索引

| 交付 | 路径 |
|------|------|
| **本汇总报告（主）** | `docs/reports/E2E-FULL-REPORT-2026-07-25.md` |
| 进度 | `docs/PROGRESS.md` |
| 方案变更 | `docs/CHANGELOG-SPEC.md` |
| 治理测试 | `tests/Feature/Api/GovernanceModerationTest.php` |

*续轮说明：以代码静态确认 + 前序实测证据 + 本轮 i18n 补丁为准；live 复跑受本机沙箱网络/Docker 权限间歇限制时，请在宿主机直接执行 Feature 与浏览器复验。*

---

## 15. 续轮（浏览器扩测 + 后台 500 修复 · 同日）

### 15.1 浏览器（IAB + Vite `127.0.0.1:5173`）e2e_b

| 项 | 结果 |
|----|------|
| 登录 | 成功进入首页，Feed 压量帖可见 |
| 热搜页/侧栏 | `#PlayCarBBS#` 热度 88 等 TOP 列表正常（首屏偶发空态后刷新有数据） |
| 暗色主题 | `data-theme=dark`，body `rgb(12,14,17)` / 字 `rgb(230,234,238)`；通知/私信/设置/主页/搜索/话题/compose 扫描无白屏 |
| `/compose` i18n | **曾显示裸键** `COMPOSE.TITLE` / `compose.publish` → **已补** 中英文 `compose.*` |
| 首页发帖 | 成功；推荐流不含自己属预期；**个人主页可见**新帖 |
| 帖详情评论 | `/posts/10317` 发表「扩测评论…」成功，嵌套树可见 |
| 私信 | e2e_b→e2e_a 发送成功，后台 messages 可见 |
| 话题 | `/topics/playcarbbs-9` 头+帖列表正常 |

### 15.2 后台 Filament

| 路径 | 修复前 | 修复后 |
|------|--------|--------|
| `/` 大盘 | 正常（会员 105、帖 ~10319、评 ~16717、热搜 TOP） | 正常 |
| `/members` | 正常 | 正常 |
| `/posts` | **500 TypeError** `postType(?string)` 收到 **PostType Enum** | **已修**，列表 10321 条可读 |
| `/comments` | **500 TypeError** 状态/展示与 Enum 不兼容 | **已修**，列表 16718 条 |
| `/topics` `/conversations` `/messages` | 正常 | 正常 |

### 15.3 代码修复

1. `frontend/src/i18n/locales/{zh-CN,en}.ts`：新增 `compose` 文案块；`ComposeView` 空内容提示改 `compose.empty`。
2. `app/Support/Admin/ContentPresentation.php`：`postType` / `statusPost` / `statusComment` / `statusColor` 接受 **Enum 或 string**；`postSummary` 用 `PostType::badge()`。
3. `PostsTable` / `CommentsTable`：状态列 format/color 与可见性比较改为 Enum 安全。

### 15.4 测试补强

- `GovernanceModerationTest::test_content_presentation_accepts_enums`（需 Docker 内 `php artisan test` 执行）。

