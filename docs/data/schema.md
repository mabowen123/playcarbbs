# 数据模型（Schema）

> 以 `database/migrations` 为准。引擎：MySQL InnoDB，`utf8mb4`。  
> **已落地**：业务表 + 自研 RBAC；表/字段注释见迁移 `2026_07_24_000200_add_table_comments.php`（MySQL `COMMENT`）。

---

## 设计原则：C 端与后台分表

**拆 `admin_users` 表。** C 端 SPA/API 使用 `App\Models\User`（`users`）；Filament 使用 `App\Models\AdminUser`（`admin_users`）+ RBAC。

**分表**：会员 `users`；运营 `admin_users` + `admin_user_role` + `roles`/`permissions`。

| 维度 | C 端用户 | 后台运营/管理员 |
|------|----------|-----------------|
| 表 | `users` | `admin_users` |
| 登录方式 | Sanctum **PAT**（`Authorization: Bearer`） | Filament **Session**（`/admin`，`web` guard） |
| 能否发帖/关注/私信 | 是（`is_active`） | 也可以：管理员本身就是普通用户，可同时用前端 |
| 能否进后台 | 否（默认无角色） | 是：挂 **RBAC 角色** 且具备 `dashboard.view` 等权限 |
| 身份真相 | `users` 行 | `admin_users` + RBAC 角色 |

### 判定逻辑（代码）

1. 注册 API → 只写 `users` → 只能走 C 端（Sanctum）。  
2. Filament `User::canAccessPanel()` → `canAccessAdmin()`：  
   - `is_active === true`  
   - 且（`super_admin` **或** 拥有 `dashboard.view` 等后台权限）  
3. 运营授权只看 `admin_user_role` → `roles` → `permissions`。  
4. 同一人可：邮箱登录后台改帖 + 用 token 在前端发帖（同一 `user_id`）。

```
                    ┌─────────────────┐
   注册/登录 API ──►│     users       │◄── Filament 登录（session）
   Sanctum token    │ id,email,pass…  │
                    └────────┬────────┘
                             │ admin_user_role
                    ┌────────▼────────┐
                    │ roles / perms   │  有后台角色 → 可进 /admin
                    └─────────────────┘
                             │
              posts / comments / follows / messages …
              （一律 user_id → users.id，无 admin_id 平行体系）
```

### 预置角色（种子）

| slug | 说明 |
|------|------|
| `super_admin` | 超管，权限短路全放行 |
| `admin` / `moderator` 等 | 见 `app/Support/Rbac/Permissions.php`，按权限点裁剪 |

种子账号：`admin@example.com` / `password` → `super_admin`（**仅开发**）。

---

## ER 概览

```
users 1---* posts 1---* post_images
users 1---* comments *---1 posts
users *---* users (follows)
users *---* likeables (likes 多态)
posts *---* topics (post_topic)
posts *---1 posts (repost_of / root)
conversations 1---* messages
admin_users *---* roles *---* permissions
notifications（Laravel 数据库通知）
personal_access_tokens（Sanctum）
```

---

## 表注释一览

| 表名 | 中文注释 | 用途 |
|------|----------|------|
| `users` | C 端会员 | Sanctum / 社交业务主体 |
| `admin_users` | 后台运营 | Filament 登录 + RBAC |
| `password_reset_tokens` | 密码重置令牌 | Laravel 默认 |
| `sessions` | Web/Filament 会话 | 后台 session 等 |
| `personal_access_tokens` | API 个人访问令牌 | Sanctum PAT，C 端 Bearer |
| `cache` / `cache_locks` | 应用缓存 | Laravel cache 驱动 |
| `jobs` / `job_batches` / `failed_jobs` | 队列 | 异步任务 |
| `roles` | RBAC 角色 | 如 super_admin、admin |
| `permissions` | RBAC 权限点 | 如 posts.update、dashboard.view |
| `admin_user_role` | 用户↔角色 | 多对多；挂了后台角色即可（在权限满足时）进后台 |
| `permission_role` | 角色↔权限 | 角色拥有的权限包 |
| `posts` | 微博/动态 | original / repost / quote |
| `post_images` | 帖子图片 | path 可为本地或七牛 key |
| `follows` | 关注关系 | follower → followee |
| `likes` | 点赞（多态） | 帖/评 |
| `comments` | 评论（无限嵌套） | parent/root/path/depth |
| `topics` | 话题 | #话题# |
| `post_topic` | 帖子-话题 | 多对多 |
| `conversations` | 双人私信会话 | user_low/high 规范化 |
| `messages` | 私信消息 | |
| `notifications` | 站内通知 | Laravel notifications |

---

## admin_users（后台运营）

| 列 | 说明 |
|----|------|
| id | 运营账号主键 |
| name | 显示名 |
| username | 唯一用户名 |
| email | 登录邮箱 |
| password | 密码哈希（仅后台） |
| is_active | 禁用后无法登录 Filament |
| remember_token / timestamps | 会话与审计 |

## users（C 端会员）

**表注释**：C 端会员与后台运营共用；后台能力由 RBAC 赋予，不是第二套用户表。

| 列 | 类型 | 注释 |
|----|------|------|
| id | bigint PK | 用户主键；全站 `user_id` 均引用此列 |
| name | string | 显示昵称 |
| username | string unique | 登录名 / @提及；公开主页用 username 非纯数字 id |
| email | string unique | 注册必填；登录可用 email 或 username |
| email_verified_at | timestamp nullable | 邮箱验证时间；注册验证码通过后写入 |
| password | string | 哈希密码；C 端与 Filament 共用 |
| avatar_path | string nullable | 头像：本地 path 或七牛 key/URL |
| bio | string(500) nullable | 个性签名/简介 |
| gender | string(16) nullable | 性别：secret/male/female/other |
| birthday | date nullable | 生日 |
| location | string(100) nullable | 所在地 |
| cover_path | string nullable | 主页背景封面：本地 path 或七牛 key |
| is_active | boolean default true | false=禁用：不可登录 API/后台 |
| remember_token | string nullable | 「记住我」（web） |
| created_at / updated_at | timestamps | |

---

## roles / permissions / 中间表

### roles
**注释**：后台与业务权限角色定义。

| 列 | 注释 |
|----|------|
| name | 展示名 |
| slug | 唯一标识，如 `super_admin` |
| description | 说明 |
| is_system | 系统内置，防误删 |

### permissions
**注释**：细粒度权限点（Filament 资源/动作）。

| 列 | 注释 |
|----|------|
| name | 展示名 |
| slug | 如 `users.update` |
| group | 分组：users/posts/… |
| description | 说明 |

### admin_user_role
**注释**：用户拥有的角色。C 端普通用户通常**零行**；运营至少一行后台角色。

### permission_role
**注释**：角色包含的权限。


## posts

**注释**：用户动态/微博；含原创、转发、引用。

| 列 | 注释 |
|----|------|
| user_id | 作者 → users.id（管理员发帖也是同一字段） |
| content | 正文，最长约 2000；纯转发可空 |
| status | published / hidden / deleted |
| type | original / repost / quote |
| repost_of_id | 直接来源帖 |
| root_post_id | 转发链根帖 |
| likes_count / comments_count / reposts_count | 计数缓存 |

## post_images
**注释**：帖子媒体图（可扩视频 URL 策略）。

| 列 | 注释 |
|----|------|
| post_id | 所属帖 |
| path | 存储 key 或 URL |
| sort | 排序 0–8 |

## follows
**注释**：关注关系。

| 列 | 注释 |
|----|------|
| follower_id | 粉丝 |
| followee_id | 被关注者 |

## likes
**注释**：多态点赞。

| 列 | 注释 |
|----|------|
| user_id | 点赞人 |
| likeable_type / likeable_id | Post 或 Comment |

## comments
**注释**：楼中楼评论；path 物化路径 + 懒加载子树，禁止默认整树。

| 列 | 注释 |
|----|------|
| post_id | 所属帖 |
| user_id | 评论者 |
| parent_id | 父评论 |
| root_id | 根评论 |
| path | 如 `1/5/9` |
| depth | 深度 0 起 |
| content | 正文 |

## topics / post_topic
**注释**：话题与帖子关联；热搜基于话题活跃聚合。

## conversations / messages
**注释**：双人私信；`user_low_id`/`user_high_id` 保证一对用户仅一会话。

## personal_access_tokens
**注释**：Sanctum API Token；仅 C 端 API 使用，与 Filament session 分离。

## notifications
**注释**：@、赞、评、系统通知等；前端短轮询未读。

## password_reset_tokens / sessions / cache* / jobs*
**注释**：Laravel 框架表；sessions 承载 Filament 后台登录态。

> C 端忘记密码**不使用** `password_reset_tokens`：与注册相同，用 Cache 存 6 位邮箱验证码（`PasswordResetEmailCodeService`）。

---

## 媒体字段约定

- `post_images.path` / `users.avatar_path`：本地 `public` 相对路径，或**七牛 object key**（入库宜规范为 key，展示时拼 CDN 域名）。

## 索引与搜索

- posts：`(status, id)`、`user_id`、FULLTEXT(`content`) ngram（MySQL）  
- users：FULLTEXT(`username`, `name`)  
- 测试环境 SQLite：FULLTEXT 用 LIKE 回退  

## 变更记录

| 日期 | 说明 |
|------|------|
| 2026-07-24 | 初版业务表 + RBAC |
| 2026-07-24 | 明确「单 users 表」设计；补全表/字段中文注释与迁移 COMMENT |

### post_images（增量 2026-07-24）
| 列 | 说明 |
|----|------|
| media_type | image \| video，默认 image；视频 CDN URL 或七牛 key |
