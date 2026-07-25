# 01 — 认证与用户

## 状态

`已完成`

> 含注册邮箱验证码

## 目标 / 非目标

**目标**

- User 扩展：`username`、`email`、`avatar_path`、`cover_path`、`bio`、`gender`、`birthday`、`location`、`is_active`
- 注册 / 登录 / 登出 / me（Sanctum PAT Bearer）
- 注册必须 `agree_policies`（accepted），前端勾选并外链条款/隐私/Cookie
- 注册邮箱验证码：发码 + 回填校验
- 公开资料、改资料、关注/取关、粉丝与关注列表
- 禁用用户无法登录；带 token 访问返回 403

**非目标**

- OAuth、JWT

## 方案

### 数据模型

见 [data/schema.md](../data/schema.md) `users`、`follows`、`personal_access_tokens`。

### 接口

见 [api/endpoints.md](../api/endpoints.md) Auth + Users。

### 规则

- `username` 唯一，注册必填；格式 `^[A-Za-z0-9_]{3,30}$`
- **email 注册必填**、唯一；登录可用 `email` 或 `username`（查询须分组 where）
- **`email_code` 必填**：先 `POST /auth/register/send-code`，Cache 存 6 位码 10 分钟；发信限频（同邮箱 60s 冷却 / 小时 10 次，同 IP 每分 5 / 每时 20，路由 throttle 10/min）；成功注册写 `email_verified_at`
- 邮件品牌：`APP_NAME=BBS`，主题「注册验证码 - BBS」
- **`agree_policies` 必须 accepted**；政策为站内页（原外链已废弃）：
  - terms: ``/policy/terms``
  - privacy: ``/policy/privacy``
  - cookie: ``/policy/cookie``
- 不可关注自己；关注幂等
- Resource 不暴露 password
- `HasApiTokens` on User；Filament 使用独立 `AdminUser` + RBAC，与本模块 C 端账号无关

### 权限

- `PATCH /me` 仅本人
- 关注类需登录

## 任务清单

- [x] users 迁移扩展 + follows 迁移
- [x] User 模型 fillable/casts/关系
- [x] AuthController：sendRegisterCode + register（email + email_code + agree_policies）
- [x] UserController / Follow 动作
- [x] API Resources
- [x] Feature 测试：注册政策、登录、关注
- [x] 更新 endpoints/schema/PROGRESS

## 实现记录
- 2026-07-24：`GET /users/{username}` 等公开资料接口增加 `auth.optional`，修复个人主页已关注不显示

- 2026-07-24：主路径认证与关注 API
- 2026-07-24：注册强制 `agree_policies` + 邮箱；前端 `LoginView` 三份政策勾选（`frontend/src/config/policies.ts`）
- 关键路径：`app/Http/Controllers/Api/V1/AuthController.php`、`app/Services/RegisterEmailCodeService.php`、`app/Mail/RegisterVerificationCodeMail.php`、`UserController.php`、`tests/Feature/Api/SocialFlowTest.php`
- 2026-07-24：邮箱注册验证码（Mail 发送 6 位码，Cache TTL 10min / 冷却 60s）；前端 `LoginView` 获取验证码并回填

### 与方案偏差

- 方案初稿未写政策同意；产品要求后增加，以本模块为准

## 测试与验收

- [x] 注册返回 token 与用户（需 email + agree_policies）
- [x] 未同意政策 422
- [x] 错误密码失败
- [ ] 禁用后登录失败（可补测）
- [x] 关注/取关主路径在 SocialFlowTest 覆盖部分场景

## 风险 / 后续

- username 变更策略：MVP 可禁止修改 username
- 建议生产开启邮箱验证
- 忘记密码见 [01b-forgot-password.md](./01b-forgot-password.md)

## 实现记录
- 2026-07-24：`GET /users/{username}` 等公开资料接口增加 `auth.optional`，修复个人主页已关注不显示（统一用户表说明 · 2026-07-24）

- **后台与 C 端写同一 `users` 表**：无独立 admins 表；Filament 用户 = 带 RBAC 角色的 User
- 详表注释：`docs/data/schema.md`；库表 COMMENT：迁移 `2026_07_24_000200_add_table_comments.php`

## 实现记录
- 2026-07-24：`GET /users/{username}` 等公开资料接口增加 `auth.optional`，修复个人主页已关注不显示（设置页 · 2026-07-24）
- 前端 `/settings` 调用 `POST /me` 更新 name/bio


## 实现记录
- 2026-07-24：`GET /users/{username}` 等公开资料接口增加 `auth.optional`，修复个人主页已关注不显示（个人资料完善 · 2026-07-24）

- `users.gender`：`secret|male|female|other`
- `POST/PATCH /me`：支持 `name`、`bio`（个性签名）、`gender`、`avatar_path`（七牛直传 key）；兼容 multipart `avatar` 本地盘
- 前端 `/settings`：头像直传 + 性别 + 签名；个人主页展示头像与性别


## 实现记录
- 2026-07-24：`GET /users/{username}` 等公开资料接口增加 `auth.optional`，修复个人主页已关注不显示（资料扩展 · 2026-07-24）

- 字段：`birthday`、`location`、`cover_path`；允许修改 `username`（`^[A-Za-z0-9_]{3,30}$`，禁纯数字，唯一）
- 媒体：`POST /media/upload-token` 增加 `type=cover` → key 前缀 `covers/{uid}/`
- 七牛开启时 `avatar_path`/`cover_path` 经 `assertOwnedMedia` 校验归属
- 前端设置页：封面/头像/用户名/性别/生日/所在地/签名；主页展示封面与元信息
