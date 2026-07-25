# 进度看板

**最近更新**：2026-07-25  
**当前焦点**（2026-07-25）：忘记密码模块已交付；七牛 P0 仍待密钥轮换与真机验收

## 总表

| 模块 | 状态 | 负责人 | 最近更新 | 备注 |
|------|------|--------|----------|------|
| 文档体系 docs/ | 已完成 | Agent | 2026-07-24 | 活 SPEC + 模块模板 |
| 00-foundation | 已完成 | Agent | 2026-07-24 | Sanctum/Filament/MySQL/CORS |
| 10a-admin-rbac | 已完成 | Agent | 2026-07-24 | 自研 RBAC + Filament 门闸 |
| 01-auth-users | 已完成 | Agent | 2026-07-24 | 资料全字段：封面/生日/所在地/改用户名 |
| 01b-forgot-password | 已完成 | Agent | 2026-07-25 | 邮箱验证码重置密码 + 吊销 PAT + 登录页入口 |
| 02-posts-media | 已完成 | Agent | 2026-07-24 | 七牛直传 + `qiniu:check` |
| 03-follow-feed | 已完成 | Agent | 2026-07-24 | explore 热度 + 前端提示 |
| 04-likes-comments | 已完成 | Agent | 2026-07-24 | 多态赞+嵌套评论 |
| 05-repost-quote | 已完成 | Agent | 2026-07-24 | repost + quote |
| 06-topics-hot | 已完成 | Agent | 2026-07-24 | 解析+热搜命令 |
| 07-mentions-notifications | 已完成 | Agent | 2026-07-24 | @与数据库通知 |
| 08-messages | 已完成 | Agent | 2026-07-24 | C 端私信 + 消息/会话双稽查 |
| 09-search | 已完成 | Agent | 2026-07-24 | FULLTEXT/LIKE 回退 |
| 10-admin-filament | 已完成 | Agent | 2026-07-24 | 主题赛道橙 + **数据大盘** Widgets |
| 11-frontend-spa | 已完成 | Agent | 2026-07-24 | 硬核论坛全站皮肤；点赞 id 比较；详情评论框默认显示
| 12-testing-deploy | 已完成 | Agent | 2026-07-24 | SocialFlowTest 24 passed |

## 环境

- Docker：`docker exec php84 bash -lc 'cd /workspace/html/playcarbbs && ...'`
- API：`http://api.playcardbbs.test/api/v1`
- 后台：`http://admin.playcardbbs.test`（`admin@example.com` / `password`）
- 前端：`cd frontend && npm run dev`
- 七牛自检：`php artisan qiniu:check`（不打印密钥明文）

## 阻塞项

P0 密钥轮换与真机 CORS 验收依赖控制台操作，代码侧清单与自检已就绪。


### 最近更新（2026-07-24 · 全站联调续）
- 三域名：`playcardbbs.test` / `api.playcardbbs.test` / `admin.playcardbbs.test`（后台 path 根路径 `/login`）
- 评论 `likes_count`/`replies_count` 默认 0（CommentResource + CreateComment）
- 会话列表补 `last_message` 预览字段
- Vite 强制 `host:0.0.0.0`；开发 `VITE_API_BASE_URL=/api/v1` 同源代理
- 七牛图/视频真传入库抽测通过；SocialFlow 24 passed
- 浏览器：e2e_b 登录、Feed/通知/私信/热搜/主页/视频详情可用

### 最近更新（2026-07-24 · 压量联调）
- 新增 `MassLoadSeeder`：默认 100 用户 × 100 帖级数据（可用 MASS_USERS / MASS_POSTS_PER_USER）
- 库量级验收：users≈104 posts≈10k+ comments≈16k likes≈35k topics=40
- 七牛真传抽测图+视频成功；发帖 `likes_count` 等 null 已在 PostResource/CreatePost 修复
- Vite 代理改为 `127.0.0.1` + Host；前端 401 登出防抖
- Filament 中文缺 `skip_to_content` / `result_count` 已补（vendor zh_CN + lang 覆盖）

### 最近更新（2026-07-24）
- 帖/评/话题后台详情：可改边界、关联跳转、去裸 ID
- 后台主题赛道橙 + 运营数据大盘（指标/趋势/热搜/治理/新会员）
- 热搜榜旁语言切换移除（与顶栏重复）；语言仅顶栏/游客工具栏
- 移除左侧栏与移动端底部「搜索」Tab，搜索仅走顶栏
- 顶栏搜索下拉：相关帖子/用户/话题建议


### 2026-07-25 浏览器扩测 + 后台 500
- 修复 Compose 裸 i18n 键
- 修复 Filament 帖子/评论列表：PostType/PostStatus/CommentStatus Enum 与 ContentPresentation 类型不匹配导致 500
- 浏览器：发帖/评论/私信/暗色/热搜/话题/后台列表复验
- 报告 §15：`docs/reports/E2E-FULL-REPORT-2026-07-25.md`

### 2026-07-25 续轮收尾
- 补全话题 i18n：`topic.notFound` / `topic.emptyPosts`（中/英）
- 静态确认：`/compose`、`ContentPresentation` 无 `/admin/` 前缀、`GovernanceModerationTest` 存在
- 报告附录：`docs/reports/E2E-FULL-REPORT-2026-07-25.md` §13–14
- 说明：本会话后半段 localhost/docker 沙箱权限间歇失败，live 全量复跑需宿主机执行

### 2026-07-25 联调续
- SocialFlow 25 passed；API 发帖/关注/赞评/引用/私信/通知/搜索/七牛 token OK
- 浏览器（e2e_b + Vite）：暗色壳层与关键页可辨；私信线程可发消息；热搜榜热度已 `topics:recompute-hot`
- 后台：Filament 布尔文案 + 大盘链接/7 日热度；登录页 200
- 遗留：全量真七牛压量、像素级 UI、Filament 登录后全资源逐点（需会话）
- 治理闭环：下架帖/隐藏评/拉黑话题/禁用用户/删除帖 → C 端 404/403/不可搜已验
- 汇总报告：`docs/reports/E2E-FULL-REPORT-2026-07-25.md`


- 2026-07-25：话题/关注流/个人帖/搜索帖改为时间正序（最早在前）
