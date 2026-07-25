# 08 — 私信

## 状态

`已完成`

## 目标 / 非目标

**目标**

- 双人会话：`user_low_id` + `user_high_id` 唯一
- 会话列表、发消息、历史分页、已读、未读总数
- 会话内轮询 3–5s（前端 11）

**非目标**

- 群聊、图片私信、已读回执多端精细同步

## 方案

### 打开会话

`POST /conversations` `{ "username": "..." }` → 找不到则创建

### 权限

仅双方可读写；禁用用户不可发

### 已读

标记对方发来的 `read_at=now()`

## 任务清单

- [ ] conversations / messages 迁移
- [ ] SendMessage Action
- [ ] Controllers
- [ ] 测试 403 与未读
- [ ] 更新文档

## 实现记录

- 2026-07-24：按 SPEC 实现主路径并接入 API/前端


### 与方案偏差

—

## 测试与验收

- [ ] 同一对用户不创建重复会话
- [ ] 第三方访问 403
- [ ] 未读计数

## 风险 / 后续

—

## 实现记录（私信 UI · 2026-07-24）
- 会话列表 + 气泡；打开会话已读；5s 轮询刷新

## 实现记录（后台稽查 · 2026-07-24）
- C 端私信不变；后台新增只读稽查资源（见 10-admin-filament）
- 权限：`messages.view`（RBAC 预置角色已含于 admin/super）

## 实现记录（会话维度稽查 · 2026-07-24）
- 后台 `ConversationResource`：按参与用户名过滤，详情内消息 RelationManager（只读）
- `MessageResource`：会话 ID / 发送者 / 参与者过滤；跳转会话详情
- 权限同 `messages.view`

## 实现记录

- 2026-07-24：会话列表返回 `last_message` 供侧栏预览。
