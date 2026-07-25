# PlayCarBBS · 玩车社区

类微博社区系统：**Laravel API + Sanctum + Filament 运营台（RBAC）+ Vue 3 SPA（Element Plus / i18n）**。

面向改装/玩车场景的信息流产品：发帖（文/图/视频）、关注流与发现、赞评转/引用、话题热搜、@ 通知、双人私信，以及后台内容治理与私信/会话稽查。

| 文档 | 说明 |
|------|------|
| [`docs/README.md`](docs/README.md) | 文档索引与交付检查清单 |
| [`docs/SPEC.md`](docs/SPEC.md) | 总规格（活文档） |
| [`docs/PROGRESS.md`](docs/PROGRESS.md) | 模块进度 |
| [`docs/api/`](docs/api/) | HTTP API 约定 |
| [`docs/data/schema.md`](docs/data/schema.md) | 表结构与关系 |
| [`docs/modules/`](docs/modules/) | 分模块方案与实现记录 |

---

## 技术栈

| 层 | 技术 |
|----|------|
| API | PHP 8.3+ · Laravel 13 · Sanctum PAT |
| 管理端 | Filament 4 · 独立 `admin_users` + RBAC |
| C 端 | Vue 3 · Vite · TypeScript · Pinia · Vue Router · Element Plus · vue-i18n |
| 媒资 | 七牛直传（upload-token） |
| 测试 | PHPUnit Feature（主路径 SocialFlow 等） |

---

## 功能一览

**C 端**

- 邮箱注册（验证码 + 政策同意）、登录、忘记密码
- 关注流 / 发现流、发帖（文本/图片/视频 URL）、详情与评论树
- 点赞、转发、引用、话题 `#tag#`、热搜榜
- 用户主页、关注关系、站内搜索
- 通知（@ / 互动摘要）、双人私信（会话 + 已读）
- 浅色 / 暗色主题，中英切换

**运营后台（`/admin`）**

- 数据大盘、会员治理、帖/评/话题审核动作
- **会话稽查**（会话维度）与 **私信稽查**（消息维度），只读
- 运营账号与角色权限（与 C 端用户分表）

---

## 仓库结构（简）

```text
app/                 # Laravel 领域与 API、Filament Resources
routes/              # api / web / console
database/            # migrations · seeders · factories
frontend/            # Vue3 SPA
docs/                # SPEC · 模块 · API · schema
scripts/             # 单机 Docker 发布脚本
tests/               # Feature 测试
```

---

## 快速开始

### 环境要求

- PHP 8.3+、Composer、MySQL 8（生产建议 FULLTEXT + ngram；SQLite 测试会 LIKE 回退）
- Node.js 20+（前端）
- 可选：Docker LNMP（下文按容器名 `php84` 示例）

### 后端

```bash
composer install
cp .env.example .env
php artisan key:generate

# 配置 .env 中 DB_*、APP_URL、FRONTEND_URL、ADMIN_DOMAIN 等
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan test
```

Docker 示例：

```bash
docker exec php84 bash -lc 'cd /workspace/html/playcarbbs && composer install && cp -n .env.example .env && php artisan key:generate'
docker exec php84 bash -lc 'cd /workspace/html/playcarbbs && php artisan migrate --force && php artisan db:seed --force && php artisan storage:link'
docker exec php84 bash -lc 'cd /workspace/html/playcarbbs && php artisan test'
```

| 入口 | 默认 |
|------|------|
| API | `http://api.playcardbbs.test/api/v1` |
| 管理后台 | `http://admin.playcardbbs.test` |
| 默认超管 | `admin@example.com` / `password`（角色 `super_admin`） |

权限说明见 [`docs/modules/10a-admin-rbac.md`](docs/modules/10a-admin-rbac.md)。

### 前端

```bash
cd frontend
cp .env.example .env
# VITE_API_BASE_URL=http://api.playcardbbs.test/api/v1
npm install
npm run dev      # 开发
npm run build    # 产出 dist，可由 nginx 托管
```

### 七牛云（可选）

在 **本地 `.env`** 填写（**勿提交真实密钥**）：

```env
QINIU_ACCESS_KEY=
QINIU_SECRET_KEY=
QINIU_BUCKET=
QINIU_REGION=z0
QINIU_DOMAIN=
QINIU_IS_PRIVATE=false
```

流程：前端 `POST /api/v1/media/upload-token` → 直传七牛 → 发帖携带 `image_urls[]`。密钥未配齐时 upload-token 返回 **503**。

---

## 部署（单机 Docker LNMP）

假设：一台机器 + nginx + `php84` 挂载代码 + 容器内 cron 执行 `schedule:run`（**无多副本**）。日常 **`git pull` 一般不必重建容器**。

| 变更类型 | 操作 |
|----------|------|
| 仅 PHP 业务 | `git pull`（OPcache 严苛时再 reload-fpm） |
| migration | pull 后 `migrate --force` |
| composer | 容器内 `composer install --no-dev -o` |
| 前端静态 | `frontend` 下 `npm ci && npm run build` |
| 镜像/cron/fpm 配置 | `docker compose up -d --force-recreate php84`（短中断） |

```bash
./scripts/deploy-single-docker.sh --migrate
./scripts/deploy-single-docker.sh --migrate --with-frontend --reload-fpm
./scripts/deploy-single-docker.sh --branch=main --migrate --reload-fpm
```

可选环境变量：`PHP_CONTAINER=php84`、`APP_PATH_IN_CONTAINER=/workspace/html/playcarbbs`。

**调度**：业务任务在 `routes/console.php`（如每 10 分钟 `topics:recompute-hot`）。全机只跑一份 cron，避免热搜重算并发互踩。

```bash
docker exec -u www-data php84 bash -lc 'cd /workspace/html/playcarbbs && php artisan topics:recompute-hot'
```

---

## 关键约定（摘自 SPEC）

| 项 | 约定 |
|----|------|
| C/B 账号 | **分表**：C 端 `users`（Sanctum）；后台 `admin_users`（Filament + RBAC） |
| 关注流 | 仅关注对象，不含自己的帖；explore 登录态排除自己 |
| 评论树 | `path` + `root_id`；子回复懒加载 |
| 转发 | `repost` + `quote`（引用需附加文案） |
| 私信 | 双人会话 `user_low_id`/`user_high_id` 唯一；后台会话/消息双稽查只读 |
| 游客 | 可浏览；写操作需登录 |

协作与模块完成定义见根目录 [`AGENTS.md`](AGENTS.md)。

---

## 安全与贡献

- 切勿提交 `.env`、密钥、生产数据库转储
- Issue / PR 欢迎；大改前建议先对照 `docs/modules/*` 更新方案，再改代码，并记入 `docs/CHANGELOG-SPEC.md`
- 默认超管密码仅用于本地种子数据，上线请立即更换

---

## License

代码基于 Laravel 骨架（MIT）。业务实现以本仓库为准；若未另行声明，可按 MIT 使用与修改。
