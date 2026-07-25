## 2026-07-25

- **01b 忘记密码**：`POST /auth/password/forgot` + `POST /auth/password/reset`；Cache 邮箱验证码 + MailRateLimiter 通道 `password_reset_code`；重置吊销全部 Sanctum token；前端 LoginView 忘记密码模式；不使用 `password_reset_tokens` 表。

- 2026-07-25：补充单机 Docker 生产发布流程与 `scripts/deploy-single-docker.sh`
- 2026-07-25：Scheduler 改 **php84 容器内 cron**（compose root 启动 cron+fpm；热搜等走 schedule:run）
- 2026-07-25：本地 Scheduler 落地——macOS 用户 crontab 每分钟 `docker exec php84 … schedule:run`（热搜 `topics:recompute-hot` 等）
## 2026-07-25

- **前端体积**：Element Plus 按需（unplugin-vue-components + auto-import）；路由懒加载；vendor manualChunks
- **话题路由 404（中文）**：`Topic::makeSlug` 保留中文；`findPublicByRouteKey` 支持 slug/name；前端话题跳转统一 `encodeURIComponent`。

| 2026-07-25 | foundation / enums | 业务字符串状态/类型统一为 `app/Enums` 分层 Backed Enum（Content/Media/User/Notification），模型 cast + scope + 校验/Filament options 回收 |
| 2026-07-25 | 10-admin / 11-frontend | ContentPresentation 兼容 Post/Comment Enum，修复后台帖/评列表 500；Compose i18n 补全 |


| 2026-07-25 | 11-frontend / 10-admin / 测试 | 全站联调报告附录：话题 i18n notFound/emptyPosts；GovernanceModeration 固化；Compose/后台 URL 前序修复入档 |

### 联调修复

- Filament Tables `zh_CN`：补 `columns.icon.boolean`（是/否），避免大盘表裸 key
- 大盘 `CommunityHealthStats`：卡片跳转改 `*Resource::getUrl`（适配后台根路径）；互动热度主指标改为近 7 日赞+评，避免压量历史数据「今日 0」误导
- 前端 `style.css`：暗色补齐 drawer/message/notification/tabs/checkbox/empty/loading/scrollbar
- `PostCard` hover 去掉浅色 fallback `#fafafa`

## 2026-07-24 · 联调修复

- 私信会话列表 API 增加 `last_message` 预览，修复前端「暂无消息」误显示
- 评论资源计数 null 归一为 0
- 前端开发机绑定 `0.0.0.0`，API 同源 `/api/v1` 代理

## 2026-07-24 — 本地三域名拆分

- Filament：`ADMIN_DOMAIN` + `path('')`，后台入口 `http://admin.playcardbbs.test/`（不再是 `/admin`）
- API 根路径返回 JSON 探测信息，不再渲染 Laravel welcome

- nginx：`playcardbbs.test` → `frontend/dist`；`api.playcardbbs.test` → Laravel API；`admin.playcardbbs.test` → Filament
- `APP_URL=http://api.playcardbbs.test`；`ADMIN_DOMAIN=admin.playcardbbs.test`；CORS 放行前端源
- 前端 `VITE_API_BASE_URL=http://api.playcardbbs.test/api/v1`；vite 代理 Host 指向 API 域
- hosts 需含：`127.0.0.1 playcardbbs.test api.playcardbbs.test admin.playcardbbs.test`


## 2026-07-24 — 压量造数与联调修复

- 新增 `database/seeders/MassLoadSeeder.php`（批量用户/帖/媒资占位/关注/赞/多级评论/转发引用/私信）
- `PostResource` 计数字段默认 0；`CreatePost` 返回 `fresh()->load(...)`
- `frontend/vite.config.ts` 代理目标 `127.0.0.1` + Host `playcardbbs.test`
- `frontend/src/api/http.ts` 401 清会话防抖
- Filament zh_CN 补全 skip_to_content、table.result_count

## 2026-07-24 — 评论头像 + 主页发起私信

- 评论节点 `el-avatar` 使用 `author.avatar_url`（含扁平深楼）
- 私信页移除用户名开聊；仅会话列表 + 从主页「私信」`POST /conversations` 后跳转 `/messages?c=`
- ProfileView 非本人展示「私信」按钮

| 2026-07-24 | 11-frontend-spa / 08-messages | 评论显示头像；私信仅从主页发起 |

## 2026-07-24 — 私信页与评论树展示重做

- 私信：双栏全高、会话 rail/未读 pill、气泡时间、Enter 发送
- 评论：拆 `CommentNode` 递归懒加载；深度 ≥2 扁平楼中楼；回复目标显示 @用户名；相对时间
- i18n 增补 messages/comment 相关文案

| 2026-07-24 | 11-frontend-spa | 私信 UI 与评论树展示逻辑重做 |

## 2026-07-24 — 硬核论坛全站皮肤（Pit Lane）

- 设计 token：`frontend/src/style.css`（铝灰底、卡钳橙、小圆角、Display/Mono 字体、pit-rail / chip-spec）
- 全站显示层对齐：App 壳 / PostCard / CommentTree / 首页 / 登录 / 热搜 / 私信 / 通知 / 主页 / 搜索 / 话题 / 设置 / 政策 / 发帖 / 详情
- 签名：左侧 pit rail、mono 计数与榜、贴纸 chip；主 CTA 仅卡钳橙，链接用 garage-led
- 顺带修复：点赞 isOwnPost 用 id；详情评论 composer 默认开启

| 2026-07-24 | 11-frontend-spa | 硬核论坛全站皮肤与显示组件适配 |

## 2026-07-24 — 清理无用 RBAC 表与代码

- 删除未使用表：`role_user`、`permission_user`、`admin_user_permission`（本期仅角色授权）
- 删除 `EnsureUserHasPermission` 中间件（无路由引用）
- `HasRoles` 仅经 `admin_user_role` 解析权限
- 文档去掉 `is_admin` / 单表分型表述

| 2026-07-24 | 01-auth-users / 02 / 11 | 资料扩展：birthday/location/cover；可改 username；七牛 cover 类型；设置页与主页展示 |
## 2026-07-24 — 移除热搜旁多语言切换

- 热搜榜标题旁 `LangSwitcher` 与顶栏重复，删除侧栏入口
- 语言切换保留：登录态顶栏 + 游客 `guest-toolbar`
- 方案：`docs/SPEC.md` 语言切换约定改为仅顶栏

## 2026-07-24 — 热搜旁多语言显示修复

2026-07-24 | 01-auth-users | 公开用户资料/粉丝关注列表/用户帖列表挂 auth.optional，登录态返回 is_following 与帖子互动态
2026-07-24 | 11-frontend-spa | 修复帖子详情评论输入框不显示（Boolean prop showComposer 默认 false）
- `LangSwitcher`：compact 不再用「中」缩写，统一「中文 / EN」
- 暗色选中态改用 brand tint，避免 `--color-white` 在 dark 下变成深色底导致不可读
- `normalizeLocale` 兼容 `zh` / `zh_CN` / `en-US`
- 热搜标题行 actions 防挤压

## 2026-07-24 — C/B 用户分表

- **方案变更**：取消「统一 users 表」；C 端 `users` + 后台 `admin_users` 分表
- RBAC 透视表改为 `admin_user_role` / `admin_user_permission`
- Filament `authGuard(admin)`；会员资源只管 User，运营资源只管 AdminUser
- 删除 `users.is_admin` 与 User 上的角色/Filament 能力

# 规格 / 实现变更日志

2026-07-24 | 11-frontend-spa | 修复 isOwnPost 误判（改用用户 id 比较）导致无法点赞他人帖子
## 2026-07-24 — 后台会员与运营账号分开展示

- Filament：`会员用户`（无 roles）与 `运营账号`（有 roles）双导航；共用 `users` 表
- `User::isStaff` / `scopeMembers` / `scopeStaff` / `syncIsAdminFlag`
- 运营菜单需 `users.assign_roles`；超管自禁/自卸 super_admin 保护


## 2026-07-24

### API 统一响应信封

- 约定：所有 `/api/*` JSON 为 `{"code":0,"data":...,"msg":"ok"}`；失败 `code` 对齐 HTTP 状态（401/422 等）
- 实现：`FormatApiResponse` 中间件 + `bootstrap/app.php` 异常渲染 + `App\Support\ApiResponse`
- 前端：`frontend/src/api/http.ts` 识别 `code!==0` 为业务错误；兼容 `message`/`errors` 读取
- 文档：`docs/api/overview.md` 同步


格式：`YYYY-MM-DD | 模块 | 变更摘要`

| 日期 | 模块 | 变更摘要 |
|------|------|----------|
| 2026-07-24 | 11-frontend-spa | 顶栏搜索微博式下拉：相关帖子/用户/话题建议 |
| 2026-07-24 | 11-frontend-spa | 移除左侧栏与移动端底部「搜索」Tab（顶栏搜索保留） |
| 2026-07-24 | 11-frontend-spa | 热搜榜旁语言切换移除（顶栏已有，避免冗余） |
2026-07-24 | 02-posts-media | 媒体 upload-token 多维限频 MediaUploadRateLimiter（图/视频分档 + IP）+ 路由 throttle 60/min
| 2026-07-24 | 02-posts-media / 11 | SPA 发帖图/视频强制七牛直传失败显式报错；禁止静默本地回退；修复 bootstrap/app.php 缺 `<?php` 致 API 500 |
2026-07-24 | 01-auth-users | 邮件品牌改为 BBS；出站邮件 MailRateLimiter 多维限频 + send-code throttle
2026-07-24 | 03-follow-feed / 11 | 关注流与推荐流排除本人帖；首页默认 Tab=推荐；禁止给自己点赞
| 2026-07-24 | 01-auth-users / 11 | 个人资料：gender 字段；/me 支持 avatar_path 七牛 key；设置页头像上传/性别/签名；主页展示 |
| 2026-07-24 | 文档体系 | 初始化 docs/ 多文件 SPEC、PROGRESS、模块方案初稿、api/data 草案、AGENTS.md |

2026-07-24 | SPEC/03/11/12 | 架构表媒体改为七牛；关注流/explore 不含自己；Feature +quote/video/settings/cursor；前端信息流 IntersectionObserver 无限滚动；登录注册响应返回邮箱

| 2026-07-24 | 11-frontend-spa | 热搜榜旁多语言切换修复：新增 LangSwitcher（固定 中文/EN 文案），顶栏+热搜标题旁双入口；刷新文案「刷新」 |

| 2026-07-24 | 03/10/11 | 探索流 7 日热度排序+复合 cursor；Filament 中文治理动作；LangSwitcher |

2026-07-24 | 11-frontend / 02-media | 日夜主题 token 统一与 Compose 视频对齐；E2eUserSeeder 多用户造数

| 2026-07-24 | 08/10/11 | 探索 Tab 热度说明 i18n；Filament 私信稽查 MessageResource（MESSAGES_VIEW 只读） |

| 2026-07-24 | 08/10/02 | 会话稽查 ConversationResource；消息按会话/发送者/参与者过滤；artisan qiniu:check + SPEC§9.1 运维清单 |

## 2026-07-24 — 后台主题与运营数据大盘

- Filament 主题调整为汽车论坛气质（赛道橙 + Slate + 暗色）
- 仪表盘升级为运营数据大盘：核心指标、活跃趋势、热搜话题、治理队列、新会员

## 2026-07-24 — 帖/评/话题后台详情体验

- 列表与详情去技术字段、关联可读可跳转；明确可改 vs 只读字段边界

## 2026-07-25
- 帖子时间线正序：话题帖、关注流、个人主页帖、搜索帖按 `id ASC`（最早在前）；关注流 cursor 改为 `id > cursor`

- 推荐流 `/feed/explore` 改为时间正序（最早在前），取消热度排序与 7 日窗口
