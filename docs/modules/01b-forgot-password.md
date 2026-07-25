# 01b — 忘记密码（邮箱验证码重置）

## 状态

`已完成`

## 目标 / 非目标

**目标**

- C 端用户通过注册邮箱 + 6 位验证码重置登录密码
- 发码限频（与注册通道隔离，复用 `MailRateLimiter`）
- 重置成功后吊销该用户全部 Sanctum PAT，强制重新登录
- 前端登录页提供「忘记密码」流程（无需独立路由）

**非目标**

- 后台 `admin_users` 密码重置（走 Filament）
- 短信 / OAuth / 安全问题找回
- 使用 Laravel 默认 `password_reset_tokens` 表（本模块用 Cache 验证码，与注册一致）

## 方案

### 数据

- 验证码：`Cache` key `password_reset_email_code:{email}`，TTL 10 分钟，最多 5 次错误
- 限频 channel：`password_reset_code`（邮箱 60s 冷却 / 小时 10；IP 每分 5 / 每时 20）

### 接口

| 方法 | 路径 | 认证 | 说明 |
|------|------|------|------|
| POST | `/auth/password/forgot` | 否 | `email` → `{cooldown,expires_in}`；未注册/禁用不发信但仍 200 |
| POST | `/auth/password/reset` | 否 | `email` + `email_code` + `password` confirmed |

路由 throttle：`10/min`。

### 规则

- 邮件主题：`重置密码验证码 - {APP_NAME}`
- 不泄露邮箱是否注册：forgot 统一文案
- 禁用账号：不发信；reset 时校验失败
- 密码：`Password::defaults()` + confirmed；User `hashed` cast
- 重置后 `tokens()->delete()`

### 前端

- `LoginView` mode=`forgot`（`?mode=forgot`）
- `auth.sendPasswordResetCode` / `auth.resetPassword`
- i18n：zh-CN / en

## 任务清单

- [x] `PasswordResetEmailCodeService` + `PasswordResetCodeMail` + 邮件模板
- [x] AuthController：sendPasswordResetCode / resetPassword
- [x] routes + endpoints 文档
- [x] Feature 测试
- [x] 前端 LoginView + store + i18n
- [x] PROGRESS / CHANGELOG-SPEC / 模块文档

## 实现记录

- 2026-07-25：首版交付；与注册验证码对称，通道隔离；防邮箱枚举

### 与方案偏差

- 无（新建模块）

## 测试与验收

- [x] 已注册邮箱 forgot 发信；未知邮箱 200 且不发信
- [x] 正确验证码可改密并用新密码登录
- [x] 错误验证码 422
- [x] 改密后旧 token 失效

## 风险 / 后续

- 生产务必配置真实 SMTP；可考虑与注册共用邮件布局组件
