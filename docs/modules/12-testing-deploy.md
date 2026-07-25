# 12 — 测试与部署说明

## 状态

`已完成`

## 目标 / 非目标

**目标**

- Feature 测试覆盖主路径（auth 政策、发帖、feed、赞评、转发、话题、通知、私信、搜索、upload-token）
- README：Docker、MySQL、migrate、七牛、Filament、frontend、ngram、政策、i18n
- `php artisan test` 绿

**非目标**

- 完整 CI 矩阵、K8s

## 方案

### 测试

- `tests/Feature/Api/SocialFlowTest.php` + 后续拆分
- SQLite 内存：FULLTEXT 用 LIKE 回退
- 七牛：未配置时 upload-token → 503（不依赖真密钥）

### README 章节

1. Docker LNMP
2. 后端 migrate/seed
3. 七牛 `.env`
4. 前端 Element + i18n
5. 管理员与 RBAC
6. FAQ：storage、CORS、站点名拼写

## 任务清单

- [x] SocialFlowTest 主路径 + 政策 + upload-token
- [x] 根 README 本地启动与七牛说明
- [x] 补测：hidden 帖、纯转发唯一、跨帖 parent、私信 403、游客浏览、数字 id、通知、搜索
- [x] 自检 docs 与代码对齐（本轮）
- [x] PROGRESS 标 12 已完成

## 实现记录

- 2026-07-24：SocialFlowTest 通过（历史）
- 2026-07-24：文档同步七牛/政策/RBAC；README 扩写

### 与方案偏差

—

## 测试与验收

- [x] `docker exec php84 ... php artisan test`（以最近一次为准）
- [ ] 真实七牛直传验收清单

## 风险 / 后续

- 密钥勿入库；轮换已泄露密钥

## 实现记录（补测矩阵 · 2026-07-24）

- `tests/Feature/Api/SocialFlowTest.php`：13 用例（主路径 + 边界）
- 修复：`auth.optional` 中间件（公开帖详情可识别 Bearer，hidden 作者可见）
- 修复：`ConversationResource`/`MessageResource` `$wrap = null`，避免 `data.data` 双重包装
- 点赞通知 `loadMissing('user')`
- 验收：`php artisan test` 全绿
- **队列**：通知 database 通道默认同步，**无需** `queue:work`（见 07 模块）

### 与方案偏差

- 无；七牛真机直传仍建议人工手测（CI 用 503 未配置断言）
## 实现记录（演示灌数 · 2026-07-24）
- `php artisan db:seed --class=DemoContentSeeder`
- 演示账号：`demo@example.com` / `password`（及 mod_wang 等，同密）
- 约 8 用户、72 帖（含转评）、156 评论、10 话题、含图/视频 URL
- `php artisan topics:recompute-hot`

### 实现记录（2026-07-24 测试扩面）
- SocialFlowTest **21** 例：quote、video_urls、POST /me、explore cursor、feed 不含自己/不能自赞
- 注册/登录 `UserResource` 在 auth 路由返回 email

## 实现记录（本地 Scheduler · 2026-07-25）

- 本地 **不依赖容器内 cron 进程**（`php84` 仅 php-fpm）
- 宿主机用户 crontab 每分钟：`docker exec php84 ... php artisan schedule:run`
- 详见根 `README.md`「定时任务（Scheduler）」

## 实现记录（容器内 cron · 2026-07-25）

- 调度改由 **php84 容器内 cron** 触发 `schedule:run`（LNMP `start-with-cron.sh` + `/etc/cron.d/laravel-schedule`）
- 宿主机用户 crontab 已移除，避免双跑
- 详见 README「定时任务（Scheduler）」

## 单机 Docker 生产发布（2026-07-25）

- 假设：单机 LNMP，`php84` 挂载代码 + 容器内 cron
- 日常：`git pull` 即可；迁移/composer/前端/OPcache 见根目录 `scripts/deploy-single-docker.sh`
- 优先 `kill -USR2` 重载 fpm，避免无谓 recreate
- 详见 README「单机 Docker 生产发布」
