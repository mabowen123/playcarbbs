# 02 — 帖子与媒体

## 状态

`已完成`

## 目标 / 非目标

**目标**

- 原创发帖：正文 + 最多 9 图（及视频能力预留）
- 帖状态 published/hidden/deleted
- 详情与作者删除
- **媒体主路径：七牛云客户端直传**；后端签发 uploadToken，回写 key/URL
- 兼容本地 multipart `images[]`（仅 API/测试可走；**SPA 主路径七牛失败须显式报错，禁止静默本地回退冒充上云**）

**非目标**

- 转发/引用业务规则细节见 05
- 私有空间签名播放（当前空间为**公开** CDN）

## 方案

### 数据

`posts`、`post_images.path`：存 **七牛 object key** 或本地相对路径；展示经 `App\Support\MediaUrl` 拼 CDN/本地 URL。

### 七牛（已拍板）

| 项 | 值 |
|----|-----|
| 空间 | `playcarbbs`（公开） |
| 区域 | 华东-浙江 `z0` |
| CDN 域名 | `http://tiohy774a.hd-bkt.clouddn.com` |
| 配置 | `.env`：`QINIU_*`（见 `.env.example`）；`config/services.php` → `qiniu` |
| SDK | `qiniu/php-sdk`，`App\Services\Qiniu\QiniuMediaService` |

**直传安全**

1. 前端 `POST /api/v1/media/upload-token`（需登录 + 路由 throttle 60/min + **MediaUploadRateLimiter** 多维限频）换 `token` + 预定 `key`（含用户前缀）
2. 浏览器直传七牛 `upload_url`（表单 file/token/key）
3. 发帖时提交 `image_urls[]`（key 或完整 CDN URL）
4. 服务端校验：域名白名单 / key 用户前缀（`QiniuMediaService` / CreatePost）
5. **禁止**把 SK 暴露给前端；SK 仅服务端签 token

**公开 vs 私有**：公开桶可直接用 CDN URL 访问；私有需每次签名。当前前端展示需要公开读，故用公开空间 + 公开域名。

### 接口

- `POST /media/upload-token` body: `type=image|video|avatar`, `ext?`
- `POST /posts` JSON：`content`, `image_urls[]`；或 multipart：`images[]`（兼容）
- `GET /posts/{id}`、`DELETE /posts/{id}`

### 规则

- content 最长 2000；无图时 content 必填
- 本地上传单图 ≤ 5MB；七牛侧限制见 `QINIU_IMAGE_MAX_BYTES` / `VIDEO_MAX_BYTES`
- 非 published 对普通用户 404
- 删除：作者 Policy

## 任务清单

- [x] 迁移 posts / post_images
- [x] Model + MediaUrl
- [x] CreatePost：本地图 + 七牛 key
- [x] MediaController upload-token
- [x] Controller + Resource + Policy
- [x] 前端 Compose 直传 + 回退
- [x] 测试：未配置七牛 503；主路径发帖
- [x] 更新文档

## 实现记录

- 2026-07-24：本地 public 发帖路径
- 2026-07-24：**方案切换为七牛直传**；`QiniuMediaService`、`MediaController`、`CreatePost` 支持 `image_urls`
- 前端：`frontend/src/api/media.ts`、`ComposeView.vue`
- 关键配置：`config/services.php` `qiniu` 段

### 与方案偏差

- 初稿「仅本地 public」→ 产品改为七牛直传；本地 multipart 保留为兼容

## 测试与验收

- [x] upload-token 未配置返回 503
- [x] upload-token 用户/视频限频 422
- [x] 带图/无图发帖主路径
- [ ] 真实七牛直传手测（依赖有效 AK/SK）
- [ ] hidden 帖路人不可见（可补测）

## 风险 / 后续

- **聊天中曾暴露 AK/SK，务必在七牛控制台轮换**
- 视频封面、头像统一走七牛 key
- 可选服务端回调确认上传完成

### 2026-07-24 上传限频

- `App\Services\MediaUploadRateLimiter`：按用户（分 image/video/avatar）+ IP 限频
  - 图/头像：用户 20 次/分、120 次/时
  - 视频：用户 6 次/分、30 次/时
  - IP：40 次/分、240 次/时（跨 kind 合计）
- 路由 `throttle:60,1` 外层防护；`MediaController` 签发前 `hit()`
- Feature：`test_upload_token_is_rate_limited_per_user` / `test_video_upload_token_has_stricter_rate_limit`

## 实现记录（视频 · 2026-07-24）
- `post_images.media_type`：image|video（迁移 `2026_07_24_120100_...`）
- `POST /posts` 支持 `video_urls[]`（最多 1）；`CreatePost` 写入 media_type=video
- 七牛 `issueUploadToken(kind=video)` 已有；演示环境允许 https 直链入库
- 与方案偏差：视频复用 post_images 表而非独立 post_videos，降低联表成本

### 2026-07-24 手测
- 真机/API：图+视频七牛直传成功，CDN 域名可访问
- 前端：去掉 Home/Compose 图片失败静默 multipart 回退；统一错误提示
- 事故：`bootstrap/app.php` 丢失 `<?php` 导致全站 500，已补回

## 实现记录（七牛自检 · 2026-07-24）
- `php artisan qiniu:check`：检查 env 是否齐全，**不输出密钥内容**；打印 CORS/轮换运维清单
- 密钥轮换与真机验收仍属运维 P0
