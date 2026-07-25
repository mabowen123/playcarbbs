# 10 — Filament 管理端

## 状态

`已完成`

## 目标 / 非目标

**目标**

- Panel `/admin`，访问：`canAccessAdmin()`（RBAC `dashboard.view` + 启用）
- 资源：Users、Roles、Posts、Comments、Topics
- 鉴权绑定 [10a-admin-rbac](./10a-admin-rbac.md)
- AdminUserSeeder：写入 `admin_users`：`admin@example.com` / `password` → `super_admin`

**非目标**

- 独立 Admin SPA

## 方案

- Filament 4 Panel path=`admin`
- AdminUser `FilamentUser::canAccessPanel` → `canAccessAdmin()`；Panel `authGuard(admin)`
- Resource 权限 slug 见 10a

## 任务清单

- [x] 安装 Filament Panel
- [x] canAccessPanel + RBAC
- [x] UserResource / RoleResource
- [x] Posts/Comments/Topics Resource
- [x] AdminSeeder
- [ ] 后台中文与表单细节打磨（可选）

## 实现记录

- 2026-07-24：Filament + 五类资源；超管种子
- 路径：`app/Filament/Resources/*`

### 与方案偏差

—

## 测试与验收

- [x] 超管可登录后台
- [ ] 无权限角色被拒（可补）

## 风险 / 后续

- Filament 中文 locale 可选

## 实现记录（中文与品牌 · 2026-07-24）
- `APP_LOCALE=zh_CN` / `fallback zh_CN`（Filament 读 Laravel locale，无 Panel::locale API）
- 面板 primary `#ff2700`，brandName PlayCarBBS Admin；去掉 FilamentInfoWidget
- 资源导航本身已是中文标签

## 实现记录（内容治理中文 · 2026-07-24）
- 帖/评/话题/用户表：中文列、状态徽章、筛选
- 行内动作：帖下架/恢复、评隐藏/恢复、话题拉黑/取消、用户禁用/启用（RBAC 门禁）
- 表单字段中文 label（Post/Comment/Topic）

## 实现记录（私信稽查 · 2026-07-24）
- `MessageResource`：导航「私信稽查」，权限 `messages.view`
- 只读列表/详情：发送者、内容、会话双方、已读时间；禁止增删改
- 路由：`/admin/messages`、`/admin/messages/{id}`


## 实现记录（会员 vs 运营分型 · 2026-07-24）

- **分表**：会员 `User`/`users`；运营 `AdminUser`/`admin_users` + RBAC
- **会员用户**（`UserResource`，slug `members`）：`users` 表；无角色字段
- **运营账号**（`StaffUserResource`，slug `staff-users`，导航「系统」）：`whereHas('roles')`；创建/编辑至少 1 角色；菜单需 `users.assign_roles`
- 保护：不可禁用当前登录运营号；不可卸掉自己的 `super_admin`；至少保留一个角色（与会员分表，不可互转）

## 实现记录（会话稽查 · 2026-07-24）
- 导航「会话稽查」：`/admin/conversations`
- 与「私信稽查」互补：会话维度 vs 消息维度


### 2026-07-24 分表
- 会员：`User` / `users`（无 RBAC）
- 运营：`AdminUser` / `admin_users` + RBAC
- Panel：`authGuard(admin)`；保护：不可禁用自己、不可卸 super_admin

## 实现记录（主题 + 数据大盘 · 2026-07-24）

- 面板主题：品牌名「玩车社区 · 运营台」；主色赛道橙 `#f97316`，灰阶 Slate；开启 darkMode；侧栏可折叠；内容区全宽
- 自定义 Dashboard：`app/Filament/Pages/Dashboard.php` 导航「数据大盘」
- Widgets：
  - `CommunityHealthStats` 会员/帖子/互动/话题私信/待治理
  - `PostsActivityChart` 近 7/14/30 日发帖·评论·点赞·注册折线
  - `HotTopicsTable` 热搜话题 TOP
  - `ModerationQueueTable` 下架/删除帖治理队列
  - `RecentMembersTable` 新注册会员

## 实现记录（帖/评/话题详情体验 · 2026-07-24）

- 统一 `ContentPresentation`：用户 `@username（昵称）`、帖/评正文摘要、话题 `#名#`，列表与表单不再展示裸 ID / path
- **帖子**：可改正文+状态；作者/类型/转发链/计数只读；列表作者与话题可点；详情顶栏下架/恢复/看作者
- **评论**：后台禁止创建；可改内容+状态；所属帖/用户/父评只读可跳转；隐藏 path/root/depth 技术字段
- **话题**：可改名+拉黑；slug 编辑锁定；帖量/热度只读
