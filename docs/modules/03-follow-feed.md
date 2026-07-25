# 03 — 关注流与发现流

## 状态

`已完成`

## 目标 / 非目标

**目标**

- `GET /feed/home`：当前用户关注的人的 published 帖，cursor 分页
- `GET /feed/explore`：全站最新 published
- `GET /users/{username}/posts`

**非目标**

- fan-out 收件箱、算法排序、已读游标云同步

## 方案

### 查询

Home：`posts.user_id IN (followee_ids) AND status=published ORDER BY id ASC`（最早在前）  
**不包含**自己的帖。

Explore：全站最新 published，**登录用户排除自己的帖**（`auth.optional` 识别当前用户）。

### 分页

cursor = 上一页最大 id；`where id > cursor`（正序分页）。

### 性能

关注列表二次查询或 whereIn；索引 `(status, id)`、`user_id`。

## 任务清单

- [ ] FeedController
- [ ] 与 Post Resource 复用
- [ ] Feature：关注后出现在 home
- [ ] 更新文档

## 实现记录

- 2026-07-24：按 SPEC 实现主路径并接入 API/前端
- 2026-07-24：关注/推荐排除本人帖；explore 挂 auth.optional


### 与方案偏差

- 2026-07-24：明确 **不包含自己**（原方案可选包含自己）。关注流 / 推荐流均排除本人帖子。

## 测试与验收

- [ ] 未关注用户帖不出现在 home
- [ ] explore 可见全站
- [ ] cursor 无重复无空洞（同页）

## 风险 / 后续

- 关注数极大时 whereIn 需优化；MVP 可接受

## 实现记录（前端 cursor · 2026-07-24）
- Home/Explore 使用 `meta.next_cursor` / `has_more` 加载更多

### 实现记录（2026-07-24 规则）
- **home**：仅 `followings`，**不包含**自己的帖
- **explore**：登录态 `user_id != me`；游客看全部 published
- meta：`next_cursor` / `has_more` / `per_page`

## 实现记录（探索流热度 · 2026-07-24）
- 方案：近 7 日 published；`score = likes*2 + comments*3 + reposts*4 + recency(10/5/0)`；`ORDER BY score DESC, id DESC`
- cursor：`{score}_{id}`；meta 增加 `sort=heat`、`window_days=7`；兼容纯 id cursor
- 关键：`app/Http/Controllers/Api/V1/FeedController.php`；测试 `test_explore_feed_orders_by_heat` / cursor


## 实现记录（时间正序 · 2026-07-25）
- home 关注流改为 `ORDER BY id ASC`；cursor：`id > cursor`
- 与方案偏差：原为最新在前，产品改为最早帖子显示在前

### 实现记录（推荐流时间正序 · 2026-07-25）
- explore 取消热度排序，改为 `ORDER BY id ASC`；cursor 为纯 id；`meta.sort=time_asc`
- 不再限制近 7 日窗口（与「按发送顺序浏览」一致）
