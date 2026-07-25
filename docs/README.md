# 文档导航

类微博系统的规格、进度与模块设计均在本目录维护。**Git 内 Markdown 为唯一进度源。**

## 快速入口

| 文档 | 说明 |
|------|------|
| [SPEC.md](./SPEC.md) | 产品总规格：目标、范围、架构、全局约定 |
| [PROGRESS.md](./PROGRESS.md) | 进度看板与当前焦点 |
| [CHANGELOG-SPEC.md](./CHANGELOG-SPEC.md) | 规格/实现变更日志 |
| [api/overview.md](./api/overview.md) | API 统一约定 |
| [api/endpoints.md](./api/endpoints.md) | 端点清单 |
| [data/schema.md](./data/schema.md) | 数据表与关系 |

## 模块文档

| 编号 | 文档 | 主题 |
|------|------|------|
| 00 | [modules/00-foundation.md](./modules/00-foundation.md) | 工程骨架、依赖、路由、CORS、env |
| 01 | [modules/01-auth-users.md](./modules/01-auth-users.md) | 认证与用户、关注 |
| 01b | [modules/01b-forgot-password.md](./modules/01b-forgot-password.md) | 忘记密码（邮箱验证码） |
| 02 | [modules/02-posts-media.md](./modules/02-posts-media.md) | 帖子与媒体（七牛直传） |
| 03 | [modules/03-follow-feed.md](./modules/03-follow-feed.md) | 关注流与发现流 |
| 04 | [modules/04-likes-comments.md](./modules/04-likes-comments.md) | 点赞与无限嵌套评论 |
| 05 | [modules/05-repost-quote.md](./modules/05-repost-quote.md) | 转发与引用 |
| 06 | [modules/06-topics-hot.md](./modules/06-topics-hot.md) | 话题与热搜 |
| 07 | [modules/07-mentions-notifications.md](./modules/07-mentions-notifications.md) | @ 与通知（短轮询） |
| 08 | [modules/08-messages.md](./modules/08-messages.md) | 私信 |
| 09 | [modules/09-search.md](./modules/09-search.md) | 全文搜索 |
| 10 | [modules/10-admin-filament.md](./modules/10-admin-filament.md) | Filament 管理端 |
| 10a | [modules/10a-admin-rbac.md](./modules/10a-admin-rbac.md) | 后台 RBAC 角色权限 |
| 11 | [modules/11-frontend-spa.md](./modules/11-frontend-spa.md) | Vue3 SPA（Element Plus / i18n） |
| 12 | [modules/12-testing-deploy.md](./modules/12-testing-deploy.md) | 测试与部署说明 |

## 模块完成时检查清单

每完成一个模块（或可交付切片）必须：

1. 勾选模块任务清单中的已完成项
2. 更新模块 **状态**（已完成 / 进行中并写清剩余 / 阻塞）
3. 填写 **实现记录**（日期、表/路由/关键路径、与方案偏差）
4. 若有变更，同步 `api/endpoints.md`、`data/schema.md`
5. 更新 `PROGRESS.md` 总表与「当前焦点」
6. 在 `CHANGELOG-SPEC.md` 追加一行：`YYYY-MM-DD | 模块 | 变更摘要`
7. 阻塞时：状态设为阻塞，在 PROGRESS 备注写清依赖

## 模块文档模板字段

每个 `modules/NN-*.md` 必须包含：

1. 状态
2. 目标 / 非目标
3. 方案（数据模型、接口、权限、边界规则）
4. 任务清单
5. 实现记录
6. 测试与验收
7. 风险 / 后续
