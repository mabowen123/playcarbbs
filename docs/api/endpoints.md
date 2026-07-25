# API 端点清单

> 实现时勾选「已实现」并保持与 `routes/api.php` 一致。前缀均为 `/api/v1`。

## Auth

| 方法 | 路径 | 认证 | 说明 | 状态 |
|------|------|------|------|------|
| POST | `/auth/register/send-code` | 否 | 发送注册邮箱验证码：`email` → `{cooldown,expires_in}` | 已实现 |
| POST | `/auth/register` | 否 | 注册：`username`,`email`,`password`,`email_code`,`agree_policies`(accepted) → token | 已实现 |
| POST | `/auth/login` | 否 | 登录返回 token | 已实现 |
| POST | `/auth/logout` | 是 | 删除当前 token | 已实现 |
| GET | `/auth/me` | 是 | 当前用户 | 已实现 |
| POST | `/auth/password/forgot` | 否 | 忘记密码发码：`email` → `{cooldown,expires_in}`（不泄露是否注册） | 已实现 |
| POST | `/auth/password/reset` | 否 | 邮箱验证码重置密码；吊销全部 PAT | 已实现 |

## Users

| 方法 | 路径 | 认证 | 说明 | 状态 |
|------|------|------|------|------|
| GET | `/users/{username}` | 可选 | 公开资料与计数 | 已实现 |
| PATCH/POST | `/me` | 是 | 更新资料：username/name/bio/gender/birthday/location/avatar_path/cover_path；multipart avatar/cover | 已实现 |
| POST | `/users/{username}/follow` | 是 | 关注 | 已实现 |
| DELETE | `/users/{username}/follow` | 是 | 取关 | 已实现 |
| GET | `/users/{username}/followers` | 可选 | 粉丝列表 | 已实现 |
| GET | `/users/{username}/followings` | 可选 | 关注列表 | 已实现 |
| GET | `/users/{username}/posts` | 可选 | 用户公开帖 | 已实现 |

## Media（七牛）

| 方法 | 路径 | 认证 | 说明 | 状态 |
|------|------|------|------|------|
| POST | `/media/upload-token` | 是 | 签发七牛直传 token；路由 throttle 60/min + MediaUploadRateLimiter（图/头像：用户 20/min·120/h，视频：6/min·30/h；IP 40/min·240/h）；未配置 503 | 已实现 |

Body 示例：`{ "type": "image|video|avatar|cover", "ext": "jpg" }`  
响应：`token, key, upload_url, domain, public_url, expires_in`

## Posts & Feed

| 方法 | 路径 | 认证 | 说明 | 状态 |
|------|------|------|------|------|
| POST | `/posts` | 是 | 发帖：JSON `content`+`image_urls[]`（七牛 key/URL）或 multipart `images[]`；可解析话题/@ | 已实现 |
| GET | `/posts/{id}` | 可选 | 帖详情 | 已实现 |
| DELETE | `/posts/{id}` | 是 | 作者删除 | 已实现 |
| POST | `/posts/{id}/repost` | 是 | 纯转发 | 已实现 |
| POST | `/posts/{id}/quote` | 是 | 引用转发 | 已实现 |
| GET | `/feed/home` | 是 | 关注时间线 cursor | 已实现 |
| GET | `/feed/explore` | 可选 | 发现流 cursor | 已实现 |

## Likes

| 方法 | 路径 | 认证 | 说明 | 状态 |
|------|------|------|------|------|
| POST | `/posts/{id}/like` | 是 | 赞帖（幂等） | 已实现 |
| DELETE | `/posts/{id}/like` | 是 | 取消赞帖 | 已实现 |
| POST | `/comments/{id}/like` | 是 | 赞评 | 已实现 |
| DELETE | `/comments/{id}/like` | 是 | 取消赞评 | 已实现 |

## Comments

| 方法 | 路径 | 认证 | 说明 | 状态 |
|------|------|------|------|------|
| GET | `/posts/{id}/comments` | 可选 | 一级评论分页；`?parent_id=` 拉子回复 | 已实现 |
| POST | `/posts/{id}/comments` | 是 | 发表评论/回复（body: content, parent_id?） | 已实现 |
| DELETE | `/comments/{id}` | 是 | 作者删除 | 已实现 |

## Topics

| 方法 | 路径 | 认证 | 说明 | 状态 |
|------|------|------|------|------|
| GET | `/topics/hot` | 可选 | 热搜榜 | 已实现 |
| GET | `/topics/{slug}` | 可选 | 话题详情 | 已实现 |
| GET | `/topics/{slug}/posts` | 可选 | 话题下帖子 | 已实现 |

## Notifications

| 方法 | 路径 | 认证 | 说明 | 状态 |
|------|------|------|------|------|
| GET | `/notifications` | 是 | 通知列表 | 已实现 |
| GET | `/notifications/unread-count` | 是 | 未读数（轮询） | 已实现 |
| POST | `/notifications/read` | 是 | 标记已读（全部或 ids） | 已实现 |

## Messages

| 方法 | 路径 | 认证 | 说明 | 状态 |
|------|------|------|------|------|
| GET | `/conversations` | 是 | 会话列表 | 已实现 |
| POST | `/conversations` | 是 | 打开/创建与某用户会话 | 已实现 |
| GET | `/conversations/{id}/messages` | 是 | 消息分页 | 已实现 |
| POST | `/conversations/{id}/messages` | 是 | 发送 | 已实现 |
| POST | `/conversations/{id}/read` | 是 | 标记已读 | 已实现 |
| GET | `/messages/unread-count` | 是 | 私信未读总数 | 已实现 |

## Search

| 方法 | 路径 | 认证 | 说明 | 状态 |
|------|------|------|------|------|
| GET | `/search` | 可选 | `q`, `type=all\|users\|posts\|topics` | 已实现 |

### 发帖媒体（2026-07-24）
- `POST /posts` body 可含 `image_urls[]`、`video_urls[]`（视频最多 1）
- `POST /media/upload-token` `type=image|video|avatar|cover`
