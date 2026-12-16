# 更新日志

## 1.1.0（2026-12-16）

**纯 PHP 容器注册与流式渲染直通**——对齐引擎 v1.22.0，移除 XML 加载依赖并补齐延迟流式与 SSE 支持。

- **移除 `XmlFileLoader`，改纯 PHP 容器注册**：删除 `src/Resources/config/services.xml`，`ZpteExtension::load()` 直接通过 `$container->register('zpte.renderer', ZpteRenderer::class)` 注册公开服务（键级透传 `default_escape` / `validation` / `sandbox` / `sandbox_policy`），并注册 `ZpteRenderer::class` 私有别名供控制器按类型自动注入；修复当前依赖组合下 `XmlFileLoader` 不存在导致的容器构建失败。
- **流式渲染与 SSE**：`ZpteRenderer` 新增 `stream()`（惰性 `\Generator`，首屏骨架 + defer 分块）与 `outStream()`（`?callable $onChunk = null`，逐块回调或无回调直出刷新，直通 `StreamedResponse`），支持 `emitHead => false` 独立 SSE 端点。
- **引擎约束收紧**：`zandy/php-template-engine` 升级为 `^1.22.0 || dev-main`，引擎调用迁移至 `Zpte` 门面，路径边界三键与沙箱配置统一走引擎写访问器。
- **文档与测试**：README 补充 `StreamedResponse` 流式示例、SSE 响应头、长驻进程请求边界 `zpte_defer_reset()` 与 FPM 缓冲注意事项；测试新增 `stream()` / `outStream()` 及 `ContainerBuilder` 加载扩展与自定义配置透传断言。

## 1.0.0（2026-12-04）

- 首版发布：以 Bundle 形式接入 Symfony 容器，提供 `zpte.renderer` 服务与 `ZpteRenderer` 类型注入，支持编译缓存渲染、默认转义、沙箱策略与 `validate()` 结构诊断。
