# 09 — 搜索

## 状态

`已完成`

## 目标 / 非目标

**目标**

- `GET /search?q=&type=all|users|posts|topics`
- MySQL FULLTEXT + **ngram**（`ngram_token_size=2`）
- 仅 published / 未拉黑话题 / 活跃用户

**非目标**

- Meilisearch、拼音纠错

## 方案

### 索引

- posts.content
- users.username, users.name（可合并生成列或双索引）
- topics.name

### 查询

`WHERE MATCH(...) AGAINST (? IN BOOLEAN MODE)`，短词 fallback `LIKE`（可选，写进实现记录）

### 部署说明

写入模块 12 / README：MySQL 配置 ngram

## 任务清单

- [ ] FULLTEXT 迁移
- [ ] SearchController
- [ ] 测试中英文关键词
- [ ] 更新文档

## 实现记录

- 2026-07-24：按 SPEC 实现主路径并接入 API/前端


### 与方案偏差

—

## 测试与验收

- [ ] 能搜到用户名与正文关键词
- [ ] type 过滤正确

## 风险 / 后续

- 环境未开 ngram 时迁移失败 → 文档标明
