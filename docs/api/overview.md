# API 总览

## 基础

- Base URL：`{APP_URL}/api/v1`（本地默认 `http://api.playcardbbs.test/api/v1`）
- 认证：`Authorization: Bearer {token}`（Sanctum Personal Access Token）
- 请求 JSON：`Accept: application/json`；写操作 `Content-Type: application/json`（上传图为 `multipart/form-data`）
- 时区：服务器 `Asia/Shanghai`；时间字段 ISO8601

## 统一响应形状

所有 `/api/*` JSON 响应统一为：

```json
{
  "code": 0,
  "data": {},
  "msg": "ok"
}
```

| 字段 | 说明 |
|------|------|
| `code` | 业务码；**0 = 成功**；失败时与 HTTP 状态一致（如 401/403/422） |
| `data` | 业务数据；无数据时为 `null` 或 `{}` |
| `msg` | 人类可读说明 |
| `meta` / `links` | 可选；分页等附加信息（成功时） |

成功示例：

```json
{
  "code": 0,
  "data": { "id": 1, "username": "alice" },
  "msg": "ok"
}
```

未授权：

```json
{
  "code": 401,
  "data": {},
  "msg": "未授权"
}
```

校验失败（422）：

```json
{
  "code": 422,
  "data": {
    "errors": {
      "field": ["错误说明"]
    }
  },
  "msg": "第一条错误或「校验失败」"
}
```

- 单资源：`data` 为对象
- 列表：`data` 为数组；分页信息放顶层 `meta`（及可选 `links`）
- 无 body 成功：`data: null` + 有意义的 `msg`

## HTTP 状态码

| 码 | 含义 |
|----|------|
| 200 | 成功 |
| 201 | 创建成功 |
| 204 | 无内容（可选） |
| 401 | 未认证 |
| 403 | 无权限 / 账号禁用 |
| 404 | 不存在 |
| 422 | 校验失败 |
| 429 | 限流（若启用） |

## 分页

### 页码分页（默认）

Query：`page`（默认 1）、`per_page`（默认 20，最大 50）

```json
"meta": {
  "current_page": 1,
  "per_page": 20,
  "total": 100,
  "last_page": 5
}
```

### Cursor 分页（Feed）

Query：`cursor`（上一页最后一条的 id，可选）、`per_page`

```json
"meta": {
  "next_cursor": 123,
  "per_page": 20,
  "has_more": true
}
```

规则：按 `id` 降序；`cursor` 表示「只要 id < cursor」。

## 认证与禁用

- 需登录路由使用 `auth:sanctum`
- `is_active=false`：登录失败；已有 token 访问受保护接口返回 403
- 管理端 Filament 不走本 API Token（独立 Session）

## 资源嵌套约定（摘要）

- **UserSummary**：id, username, name, avatar_url
- **User（资料）**：bio、gender、birthday、location、avatar_url、cover_url、followers/followings/posts_count 等
- **Post**：含 author、images、topics、repost_of 摘要、计数、`liked_by_me` / `reposted_by_me`（登录时）
- **Comment**：含 author、parent_id、root_id、depth、`replies_count`、可选 `liked_by_me`

端点清单见 [endpoints.md](./endpoints.md)。
