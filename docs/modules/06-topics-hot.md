# 06 — 话题与热搜

## 状态

`已完成`

## 目标 / 非目标

**目标**

- 发帖解析 `#话题#`，upsert topics，写 post_topic
- 话题详情与话题时间线
- 热搜：近 24h 发帖量，Artisan 定时重算
- `is_blocked` 话题排除热搜与新挂载

**非目标**

- 运营人工热搜编辑台（Filament 可后续加排序字段）

## 方案

### 解析

正则：`#([^#]{1,50})#`，过滤空白；slug 可用 Str::slug 或 hash 中文

### 热搜

命令 `topics:recompute-hot`：统计 24h 内 published 帖关联话题，写 `hot_score` 或缓存列表  
调度：每 10 分钟（`routes/console.php`）

### 接口

`GET /topics/hot`、`/topics/{slug}`、`/topics/{slug}/posts`

## 任务清单

- [ ] topics / post_topic 迁移
- [ ] ContentParser 话题部分
- [ ] 发帖集成
- [ ] 热搜命令 + schedule
- [ ] API
- [ ] 更新文档

## 实现记录

- 2026-07-24：按 SPEC 实现主路径并接入 API/前端



### 与方案偏差

- 2026-07-25：中文话题不再依赖 `Str::slug`（会得到空串再 hash）。`makeSlug` 保留 Unicode；C 端 `GET /topics/{key}` 同时按 **slug 或 name** 解析，兼容正文 `#话题#` 用名称跳转与历史 hash slug。

## 测试与验收

- [ ] 发帖自动建话题
- [ ] 拉黑后不可再挂、热搜不可见
- [ ] 命令重算稳定

## 风险 / 后续

- 中文 slug 策略需统一


## 实现记录（时间正序 · 2026-07-25）
- `GET /topics/{slug}/posts`：`ORDER BY posts.id ASC`，最早在前

## 实现记录（调度落地 · 2026-07-25）

- 命令与 `Schedule::everyTenMinutes` 早已有；本地通过 **宿主机 crontab → docker exec schedule:run** 真正触发
- 见 README「定时任务」与模块 12 记录

## 实现记录（容器内 cron · 2026-07-25）

- 调度改由 **php84 容器内 cron** 触发 `schedule:run`（LNMP `start-with-cron.sh` + `/etc/cron.d/laravel-schedule`）
- 宿主机用户 crontab 已移除，避免双跑
- 详见 README「定时任务（Scheduler）」
