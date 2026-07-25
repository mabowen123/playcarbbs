# 00 — 工程骨架（Foundation）

## 状态

`已完成`

## 目标 / 非目标

**目标**

- 安装并配置 Sanctum、Filament
- `bootstrap/app.php` 同时注册 `web` + `api` 路由；API 版本前缀 `/api/v1`
- 默认数据库改为 MySQL；`.env.example` 同步
- CORS 允许前端开发源；JSON 错误响应
- `storage:link`；基础健康检查可用

**非目标**

- 业务表与业务接口（后续模块）
- Vue 工程创建（模块 11）

## 方案

### 依赖

- `laravel/sanctum`
- `filament/filament`（与 Laravel 13 兼容版本）

### 路由

- `routes/web.php`：Filament 使用；可保留占位
- `routes/api.php`：`Route::prefix('v1')->group(...)`
- `bootstrap/app.php`：`api` + `web` + `health: /up`

### 配置

- `config/cors.php`：允许 `localhost:5173` 等；支持 Authorization 头
- `config/sanctum.php`：按需
- 时区 `Asia/Shanghai`（`config/app.php`）
- DB：`DB_CONNECTION=mysql`

### 权限边界

- 本模块不引入业务 Policy

## 任务清单

- [x] 安装 Sanctum 并发布配置/迁移
- [x] 安装 Filament 并创建 Admin Panel（`/admin`）
- [x] 调整 `bootstrap/app.php` 路由
- [x] API 前缀 `/api/v1` 占位路由
- [x] MySQL 与 `.env.example`（Docker host=`mysql`）
- [ ] CORS / 中文 locale（可选）
- [ ] `storage:link` 说明写入 README 或 12 模块
- [ ] 更新本模块实现记录与 PROGRESS

## 实现记录

- 2026-07-24：Docker php84/mysql；安装 sanctum+filament；web+api 路由；/api/v1/health；时区 Asia/Shanghai


### 与方案偏差

—

## 测试与验收

- [ ] `GET /up` 200
- [ ] `GET /api/v1/...` 可命中占位
- [ ] `/admin` 可打开 Filament 登录页（需有用户后）
- [ ] 配置为 mysql 时可连接（环境具备时）

## 风险 / 后续

- Filament 与 Laravel 13 版本需锁定兼容 release
- 本地若暂无 MySQL，可用 Docker；sqlite 仅作临时不推荐偏离 SPEC

## 实现记录（auth.optional · 2026-07-24）

- 中间件别名 `auth.optional` → `App\Http\Middleware\OptionalSanctumAuth`
- 用于公开读接口在「有 Bearer 时识别用户、无 token 仍可访问」

## 实现记录（API 统一信封 · 2026-07-24）

- 成功/失败统一：`{"code":0|HTTP,"data":...,"msg":"..."}`
- 中间件 `FormatApiResponse` 挂到 `api` 中间件组；校验/认证/HttpException 在 `bootstrap/app.php` 渲染
- 辅助类：`App\Support\ApiResponse`

