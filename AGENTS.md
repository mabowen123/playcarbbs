# AGENTS 约定

本仓库为类微博系统（Laravel API + Filament + Vue3）。协作时以 `docs/` 下活 SPEC 为准。

## 必读

1. 开工前阅读 [`docs/SPEC.md`](docs/SPEC.md) 与 [`docs/PROGRESS.md`](docs/PROGRESS.md)
2. 实现某一模块前阅读对应 [`docs/modules/`](docs/modules/) 文档
3. 接口与表结构对照 [`docs/api/`](docs/api/) 与 [`docs/data/schema.md`](docs/data/schema.md)

## 模块完成定义

同时满足才可把模块标为 **已完成**：

1. 代码可运行的交付切片
2. 适用的测试已补充并通过（或模块文验收项已手测勾选）
3. 模块文档：状态、任务清单、实现记录已更新
4. [`docs/PROGRESS.md`](docs/PROGRESS.md) 与 [`docs/CHANGELOG-SPEC.md`](docs/CHANGELOG-SPEC.md) 已更新
5. 若有接口/表变更，已同步 `docs/api/*` 与 `docs/data/schema.md`

未更新 SPEC 视为模块未收尾。

## 方案变更

1. 先改模块文档中的「方案」
2. 再改代码
3. 在 `docs/CHANGELOG-SPEC.md` 记一笔，并在模块文「与方案偏差」说明（若实现与原方案不同）

## 进度更新清单

完成或阶段性交付时执行 [`docs/README.md`](docs/README.md) 中的检查清单。

## 回复语言

对用户使用中文回复。
