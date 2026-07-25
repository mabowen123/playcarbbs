# 05 — 转发与引用

## 状态

`已完成`

## 目标 / 非目标

**目标**

- `type`: original | repost | quote
- 纯转发可无正文；同用户对同帖仅一次纯转发
- 引用必填附加文案，展示原帖卡片
- `repost_of_id` / `root_post_id`；维护 `reposts_count`

**非目标**

- 转发并改图链、转发可见范围细粒度

## 方案

### 接口

- `POST /posts/{id}/repost`
- `POST /posts/{id}/quote` body: `{ "content": "..." }`
- 或统一 `POST /posts` 带 type（二选一，实现时固定一种并写偏差）

### 校验

- 目标必须 published
- root 继承：`root_post_id = source.root_post_id ?? source.id`
- 禁止异常环

### Resource

- 嵌套 `repost_of` 摘要（作者、正文截断、图首图）

## 任务清单

- [ ] 迁移字段（若 02 未含 type）
- [ ] CreateRepost / CreateQuote
- [ ] 计数与唯一约束
- [ ] 测试
- [ ] 更新文档

## 实现记录

- 2026-07-24：按 SPEC 实现主路径并接入 API/前端


### 与方案偏差

—

## 测试与验收

- [ ] 二次纯转发失败或幂等返回已有
- [ ] 引用无 content 422
- [ ] 删除转发回滚计数

## 风险 / 后续

—

## 实现记录（前端引用 · 2026-07-24）
- SPA PostCard 支持 quote 对话框（纯转发仍一键）
