# 产品总规格（SPEC）

> 状态：方案已锁定，实现按模块推进。变更请同步 [CHANGELOG-SPEC.md](./CHANGELOG-SPEC.md)。

## 1. 产品目标

构建前后端分离的 **类微博** 社交系统：

- 用户发帖（文+图）、关注时间线、发现流
- 点赞、无限嵌套评论
- 转发 / 引用
- 话题与热搜
- @ 提及与通知中心（短轮询）
- 私信（双人会话，短轮询）
- 用户 / 帖子 / 话题搜索（MySQL FULLTEXT）
- Filament 管理后台（用户与内容治理）

## 2. 成功标准

- 用户可完成：注册登录 → 关注 → 发帖/图 → 转发/引用 → 话题 → 嵌套评论 → 点赞 → @ 产生通知 → 私信 → 搜索 → 刷关注流/发现流/热搜 → 个人主页
- 管理员可在 Filament：禁用用户、下架/删除帖与评、管理话题（含拉黑）
- 主路径具备 Feature 测试；文档进度与实现一致

## 3. 技术架构

| 层级 | 选型 |
|------|------|
| API | Laravel 13，前缀 `/api/v1` |
| 认证（用户端） | Laravel Sanctum **Personal Access Token**（`Authorization: Bearer`） |
| 管理端 | Filament（`/admin`）+ **自研 RBAC**（角色/权限，见 modules/10a） |
| 用户端 | 同仓 `frontend/`：Vue3 + Vite + TS + Pinia + Vue Router + **Element Plus** + **vue-i18n** |
| 数据库 | MySQL（InnoDB，FULLTEXT 使用 ngram） |
| 媒体 | **七牛云**客户端直传（公开空间）；本地 `public` disk 仅作头像/兼容回退 |
| 时间线 | 按关注关系 **读时实时查询**（非 fan-out inbox） |
| 通知/私信实时性 | **短轮询**（不做 WebSocket） |
| 搜索 | MySQL FULLTEXT |

```
[ Vue SPA :5173 ] --Bearer PAT--> [ Laravel /api/v1 ]
       |                                 |
       +-- 七牛直传(图/视频)              +-- MySQL
       |                                 +-- 七牛 key/url 存 post_images
                                         +-- Filament /admin（session + RBAC）
```

## 4. 范围

### 4.1 在范围内

见 [PROGRESS.md](./PROGRESS.md) 模块 00–12。

### 4.2 明确不做（本阶段）

- WebSocket / Reverb 真推送（通知/私信仍用短轮询）
- Meilisearch / Scout
- 群聊、直播、复杂推荐算法
- 私有空间签名播放 / 复杂 CDN 回源策略（当前公开空间 + 固定域名）
- 多租户/ABAC 行级权限（后台已有 RBAC）
- 原生移动 App

## 5. 全局业务约定

| 项 | 约定 |
|----|------|
| 语言/时区 | 默认中文；C 端 **zh-CN / en** i18n；`Asia/Shanghai` |
| 用户名 | 唯一；`@` 仅匹配 `[A-Za-z0-9_]+` |
| 话题语法 | `#话题名#` |
| 帖子正文 | 最长约 2000 字；纯转发允许空正文 |
| 图片/视频 | 图最多 9；视频最多 1；七牛直传后提交 `image_urls`/`video_urls`；`post_images.media_type` |
| 帖子状态 | `published` / `hidden` / `deleted`（对外默认仅 published） |
| 分页 | Feed 用 cursor（按 id 倒序）；其它列表默认 page，每页 20 |
| 关注流 | **仅关注对象**，不含自己的帖；explore 登录态排除自己 |
| 禁用用户 | C 端 `users.is_active=false`：不可登录/发帖/私信；后台 `admin_users.is_active=false`：不可进 Filament |
| 后台授权 | RBAC 仅绑定 `admin_users`：`roles`/`permissions`/`admin_user_role`；`super_admin` 短路 |
| 通知轮询 | 登录后约 20s 拉未读数 |
| 私信轮询 | 会话打开时约 3–5s |
| 评论树 | `path` + `root_id`；子回复 **懒加载**，禁止默认一次返回整棵深树 |
| 转发 | `repost`（纯转，可限制同用户同帖一次）+ `quote`（必填附加文案） |
| 热搜 | 近 24h 话题新帖量，定时命令重算；拉黑话题排除 |

### 5.1 访问与账号

| 项 | 约定 |
|----|------|
| 游客 | 可浏览 explore/帖详情/用户主页/热搜/搜索；写操作需登录 |
| 注册 | 邮箱 + 邮箱验证码 + `agree_policies`；政策为站内 `/policy/*` |
| 忘记密码 | 注册邮箱 + 邮箱验证码重置；成功后吊销全部 PAT；不泄露邮箱是否存在 |
| 我的主页 | SPA 路由 `/u`（token 查自己）；他人 `/u/{username}`；禁止纯数字 id |
| C/B 用户表 | **分表**：C 端 `users`（Sanctum）；后台 `admin_users`（Filament + RBAC） |
| 密码 | Laravel `hashed` cast（bcrypt），**不是 MD5** |
| 通知 | `SocialActivityNotification` → database 通道 **同步**写入，默认不启队列 |

### 5.2 信息流与前端体验

| 项 | 约定 |
|----|------|
| 布局 | 类微博/改装站三栏；品牌红 `#ff2700` |
| 分页 | Feed cursor：`meta.next_cursor` + `meta.has_more`；前端无限滚动 + 手动加载更多 |
| 语言切换 | 仅顶栏（游客工具栏保留）；localStorage `playcarbbs.locale` |

## 6. 仓库结构（目标）

```
playcarbbs/           # Laravel 后端 + Filament
  app/
  routes/api.php      # /api/v1
  docs/               # 本 SPEC 体系
  frontend/           # Vue3 SPA（模块 11）
AGENTS.md             # Agent 协作约定
```

## 7. 实现顺序

推荐严格按模块编号 00 → 12。可并行时仍各自维护模块文档。

## 8. 文档与代码一致性

- 接口真相：`docs/api/endpoints.md` + 实际路由
- 表结构真相：迁移文件；`docs/data/schema.md` 必须在表变更后同步
- 进度真相：`docs/PROGRESS.md`

## 补充决策（2026-07-24）

- **媒体**：七牛公开空间客户端直传；后端只签 token 与校验 key；详见 `modules/02-posts-media.md`
- **注册**：邮箱 + 邮箱验证码 + 同意 terms/privacy/cookie
- **后台授权真相**：自研 RBAC（`10a`），主体为 `admin_users`
- **前端**：Element Plus + vue-i18n（zh-CN/en）

- **访问控制（前端）**：游客可浏览公开内容；发帖/评论/点赞/转发/关注/私信/通知需登录。
- **政策页**：服务条款/隐私/Cookie 为 SPA 站内路由，非外链跳转。

## 媒体补充（2026-07-24）
- 图片与视频均可七牛客户端直传；发帖可带 `image_urls` / `video_urls`
- 媒体行存在 `post_images`，以 `media_type` 区分
- 本地演示可用 `DemoContentSeeder` 快速填充信息流

## 产品补充（2026-07-24）
- 信息流前端须支持 cursor 加载更多（与 API meta 对齐）
- 引用转发：C 端提供 quote 入口（附加文案）
- 用户设置：可改昵称/简介（`POST/PUT /me`）
- 管理端默认中文（`APP_LOCALE=zh_CN`），品牌色与 C 端一致

## 9. 迭代焦点（活文档）

当前阶段：**主链路已通**，后续以运维验收与体验打磨为主。

| 优先级 | 项 | 状态 |
|--------|----|------|
| P0 | 七牛密钥轮换 + 真机 CORS/域名验收 | 待运维（已提供 `php artisan qiniu:check` 自检 + 清单） |
| P1 | Feature 覆盖 quote / video_urls / settings / cursor / explore heat | **已完成（24 tests）** |
| P1 | 信息流无限滚动 | **已完成** |
| P2 | Filament 表单字段细抠中文与内容治理验收 | **已完成** |
| P2 | 探索流排序策略 | **已完成** |
| P2 | 热搜侧栏语言切换 | **已撤销（冗余）** |
| P3 | 探索流前端展示「热度」标识 / 排序说明 | **已完成** |
| P3 | 后台内容稽查（私信 MESSAGES_VIEW） | **已完成**（Message + Conversation） |
| P3 | 私信会话维度稽查 / 按用户过滤增强 | **已完成** |

### 9.1 七牛运维清单（P0）

1. 若 AK/SK 曾泄露：在七牛控制台**轮换密钥**，只写入服务器 `.env`，禁止提交仓库。  
2. 空间 CORS：允许前端源（如 `http://127.0.0.1:5173` / 生产域名），方法含 POST/PUT。  
3. 公开域名可访问；客户端 `upload-token` 后直传。  
4. 本地执行：`docker exec php84 bash -lc 'cd /workspace/html/playcarbbs && php artisan qiniu:check'`  
5. SPA 真机发图/发视频验收。

变更请同步 [CHANGELOG-SPEC.md](./CHANGELOG-SPEC.md) 与 [PROGRESS.md](./PROGRESS.md)。

