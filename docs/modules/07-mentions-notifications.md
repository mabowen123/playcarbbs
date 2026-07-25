# 07 — @ 与通知

## 状态

`已完成`

## 目标 / 非目标

**目标**

- 解析 `@username`（`[A-Za-z0-9_]+`）
- 数据库通知：提及、评论、回复、点赞、关注、转发等
- API：列表、未读数、标记已读
- 前端轮询约定 20s（实现于 11）

**非目标**

- WebSocket 推送、邮件通知

## 方案

### 通知类型（data 结构约定）

统一：`type`、`actor_id`、`actor_username`、`entity_type`、`entity_id`、`message` 摘要

### 触发点

- 发帖/评论 ContentParser 命中用户 → Mentioned
- 评论帖/回复评 → Commented / Replied
- 点赞、关注、转发 → 对应类型
- 不给自己发通知

### 接口

见 endpoints Notifications 段

## 任务清单

- [ ] notifications 迁移
- [ ] Notification 类
- [ ] 业务 Action 接入
- [ ] NotificationController
- [ ] 测试未读与已读
- [ ] 更新文档

## 实现记录

- 2026-07-24：按 SPEC 实现主路径并接入 API/前端


### 与方案偏差

—

## 测试与验收

- [ ] @ 有效用户产生通知
- [ ] 无效 username 忽略
- [ ] unread-count 准确

## 风险 / 后续

- 通知风暴：MVP 可不合并

## 实现记录（队列说明 · 2026-07-24）

- `SocialActivityNotification::via` = `database`；**未** `ShouldQueue` → 同步写 `notifications`
- 前端约 20s 轮询未读；**默认无需** `php artisan queue:work`
- 若未来改异步：实现 `ShouldQueue` + worker，并更新本条
