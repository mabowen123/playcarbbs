# 04 — 点赞与无限嵌套评论

## 状态

`已完成`

## 目标 / 非目标

**目标**

- 多态 likes：帖与评
- 评论无限嵌套：`parent_id` + `root_id` + `path` + `depth`
- 列表：默认一级评论分页；`parent_id` 懒加载子回复
- 点赞幂等；计数缓存字段维护

**非目标**

- 默认一次返回整棵深树
- 评论编辑历史

## 方案

### 写入评论

1. 校验 post published
2. 若有 parent：同 post_id；继承 root；`path = parent.path + '/' + newId`（先 insert 再更新 path 或用临时策略）
3. 通知父评作者 / 帖作者（模块 07 可接）

### 读取

- `GET /posts/{id}/comments`：`parent_id` 为空时 depth=0
- 每条带 `replies_count`

### 点赞

- toggle 或 POST/DELETE；重复 POST 仍 200

## 任务清单

- [ ] likes / comments 迁移
- [ ] Actions：ToggleLike、CreateComment
- [ ] API + Policy
- [ ] 计数维护（模型事件或事务）
- [ ] 测试嵌套与跨帖 parent 拒绝
- [ ] 更新文档

## 实现记录

- 2026-07-24：按 SPEC 实现主路径并接入 API/前端


### 与方案偏差

—

## 测试与验收

- [ ] 三级以上回复 path/depth 正确
- [ ] 懒加载子回复
- [ ] 赞帖赞评幂等

## 风险 / 后续

- path 与 id 生成顺序需小心事务
