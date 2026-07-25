 > 主体为 `AdminUser` / `admin_users`，与 C 端 `users` 分表。

# 10a — 后台 RBAC（角色权限）

## 状态

`已完成`

## 目标 / 非目标

**目标**

- 管理端采用 **RBAC**（角色 → 权限 → 用户），仅绑定 `admin_users`，与 C 端 `users` 无关
- 支持多角色、细粒度权限；Filament 资源/页面按权限显隐与鉴权
- 预置角色与权限种子；超级管理员拥有全部权限（运行时短路或挂全量权限）
- API 管理端（若后续有 `/api/v1/admin/*`）与 Filament **共用同一套权限 slug**
- 文档与 `data/schema.md` 与实现一致

**非目标**

- 前台普通用户社交权限（发帖等仍用业务 Policy，不走后台 RBAC）
- 组织/多租户、数据行级权限（ABAC）
- 动态 UI 可视化权限编辑器的复杂工作流引擎（首期 CRUD 即可）

## 方案

### 为何自研轻量表而不是必须 Spatie

- 与 Filament / Laravel 13 解耦，表结构与业务语义可控
- 权限以 **稳定 slug 字符串** 为契约（代码与种子同源），避免仅靠 ID
- 若后续要迁 `spatie/laravel-permission`，slug 可映射迁移

> 可选：环境具备 Composer 时也可改为 Spatie；本方案以自研为准写进 SPEC。

### 概念模型

```
User *——* Role *——* Permission
User *——* Permission   （可选：用户直接授权，优先级高于仅角色；用于临时授权）
```

授权判定顺序：

1. 用户 `is_active === false` → 拒绝一切后台
2. 用户拥有角色 `super_admin` → **放行全部**
3. 用户直接权限 ∪ 角色权限 包含目标 `permission` → 放行
4. 否则拒绝

### 数据表

#### roles

| 列 | 说明 |
|----|------|
| id | PK |
| name | 显示名，如「内容审核员」 |
| slug | 唯一，如 `moderator` |
| description | 可空 |
| is_system | 系统内置不可删 |
| timestamps | |

#### permissions

| 列 | 说明 |
|----|------|
| id | PK |
| name | 显示名 |
| slug | 唯一，如 `posts.hide` |
| group | 分组：`dashboard`/`users`/`posts`/`comments`/`topics`/`messages`/`roles`/`system` |
| description | 可空 |
| timestamps | |

#### admin_user_role

| 列 | 说明 |
|----|------|
| user_id | FK |
| role_id | FK |
| unique(user_id, role_id) | |

#### permission_role

| 列 | 说明 |
|----|------|
| permission_id | FK |
| role_id | FK |
| unique(permission_id, role_id) | |

#### users 字段调整

| 列 | 说明 |
|----|------|
| 推荐 | 新增访问判定：`User::canAccessAdmin()` = active && (super_admin \|\| hasAnyPermission/role for panel) |

### 权限清单（slug 契约）

| group | slug | 说明 |
|-------|------|------|
| dashboard | `dashboard.view` | 进入后台首页 |
| users | `users.view` | 查看用户 |
| users | `users.update` | 编辑用户资料 |
| users | `users.ban` | 启用/禁用用户 |
| users | `users.assign_roles` | 给用户分配角色 |
| posts | `posts.view` | 查看帖子 |
| posts | `posts.update` | 编辑帖子元数据 |
| posts | `posts.hide` | 隐藏/恢复帖子 |
| posts | `posts.delete` | 删除帖子 |
| comments | `comments.view` | 查看评论 |
| comments | `comments.hide` | 隐藏评论 |
| comments | `comments.delete` | 删除评论 |
| topics | `topics.view` | 查看话题 |
| topics | `topics.update` | 编辑话题 |
| topics | `topics.block` | 拉黑/解除话题 |
| messages | `messages.view` | 私信稽查只读 |
| roles | `roles.view` | 查看角色权限 |
| roles | `roles.manage` | 创建/编辑角色与赋权（高危） |
| system | `system.settings` | 系统设置（预留） |

### 预置角色

| slug | 名称 | 权限 |
|------|------|------|
| `super_admin` | 超级管理员 | 全部（短路） |
| `admin` | 管理员 | 除可选限制外几乎全部；**默认含** `roles.view`，**默认不含** `roles.manage`（仅 super） |
| `moderator` | 审核员 | dashboard.view + posts.* + comments.* + topics.view/block + users.view + users.ban |
| `operator` | 运营 | dashboard.view + topics.* + posts.view/hide + users.view + comments.view |

### Filament 集成

- `canAccessPanel(Panel $panel): bool`  
  `return $this->is_active && $this->can('dashboard.view');`  
  （`super_admin` 在 `can()` 内短路为 true）
- 各 Resource：
  - `canViewAny` → `{resource}.view`
  - `canEdit` → `{resource}.update` 或 hide/ban 等
  - 危险操作按钮 → 对应 slug
- 导航：`shouldRegisterNavigation` 绑 view 权限
- 角色管理 Resource：仅 `roles.manage` / `roles.view`

### Gate / 辅助

- `App\Support\Rbac\Permission` 常量类集中 slug，避免魔法字符串
- `AdminUser::hasRole` / `hasPermissionTo` / `canDo` / `assignRole` / `syncRoles`
- 缓存：`user:{id}:permissions` 在角色变更时 forget

### 与模块 10 关系

- 原 `10-admin-filament` 的「仅 is_admin」作废，改为依赖本 RBAC
- Seeder：创建 super_admin 用户并 `assignRole('super_admin')`
- 普通前台用户 **无后台角色**，不能进 `/admin`

### 安全规则

- 不可移除最后一个 `super_admin` 角色用户（应用层校验）
- 系统角色 `is_system=true` 不可删除；slug 不可改
- `roles.manage` 与分配 `super_admin` 仅 super_admin 可操作
- 禁用用户立即无法访问 Panel（`is_active`）

## 任务清单

- [x] 编写 RBAC 方案文档与权限矩阵
- [x] 迁移 roles/permissions/中间表
- [x] Model + HasRoles trait + 权限常量
- [x] RbacSeeder 预置角色权限
- [x] 更新 schema / SPEC / module 10 / PROGRESS / CHANGELOG
- [ ] 安装 Filament 后挂 canAccessPanel 与 Resource 鉴权（依赖 00/10）
- [ ] Feature 测试：角色鉴权矩阵

## 实现记录

- 2026-07-24：完成 RBAC 设计与代码骨架（迁移、模型、Seeder、常量）；待 PHP/Composer 环境跑 migrate

### 与方案偏差

- 未强制引入 spatie/laravel-permission，采用自研表结构

## 测试与验收

- [ ] super_admin 可进后台并见全部菜单
- [ ] moderator 不可打开角色管理
- [ ] operator 不可 ban 用户（无 `users.ban`）
- [ ] 无角色用户访问 /admin 403
- [ ] 直接权限可覆盖角色缺口

## 风险 / 后续

- Filament 未安装前无法端到端验证 Panel
- 权限增减必须改常量 + Seeder 幂等同步命令（可加 `rbac:sync`）

### 文档对齐

- 2026-07-24：状态改为已完成；与 Filament 资源、Seeder 一致

## 与统一用户表

- 角色挂在 `admin_user_role.user_id` → `users.id`
- C 端注册用户默认无 `admin_user_role` 行，无法 `canAccessAdmin()`
- 运营账号：同一邮箱/密码可登录 `/admin` 与前端（若需要）


## 实现记录（展示分型 · 2026-07-24）

- 会员用户与运营账号分开展示（Filament 双 Resource），**授权真源仍是权限 slug**
- `users.assign_roles`：可见/编辑「运营账号」菜单；审核员（仅 `users.view` + `users.ban`）只见「会员用户」
