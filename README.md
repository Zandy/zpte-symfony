English | [中文](#zpte-symfony-bridge中文版)

# ZPTE Symfony Bridge

Symfony bridge: plugs [Zandy PHP Template Engine](https://zpte.dev) (ZPTE) into Symfony as a
rendering service — `.htm` templates are rendered through the compiled cache, with default
escaping and sandbox support.

## Installation

```bash
composer require zandy/zpte-symfony
```

(Both the engine and the bridge are published on Packagist, so a plain `composer require` works;
a VCS/path repo is only needed for unreleased development versions.)

## Wiring It Up

1. Enable the Bundle (`config/bundles.php`):

```php
return [
    // …
    Zpte\Symfony\ZpteBundle::class => ['all' => true],
];
```

2. Configuration (`config/packages/zpte.yaml`):

```yaml
zpte:
    views_path: '%kernel.project_dir%/templates'
    cache_path: '%kernel.cache_dir%/zpte'
    default_escape: 'html'   # strongly recommended in production (XSS fallback)
    validation: true         # can be false in production (saves 15~21% compile time)
    sandbox: false           # must be enabled for user-writable templates
```

3. Controller injection and usage:

```php
public function user(Zpte\Symfony\Services\ZpteRenderer $zpte): Response
{
    return new Response($zpte->render('user.htm', ['name' => 'Tom']));
}
```

## Streaming

`ZpteRenderer::stream()` returns a lazy `\Generator`: the first-screen skeleton is
yielded first, then `defer` components in chunks (engine v1.22.0). A plain template
yields a single full-HTML chunk. Using `defer` or `emitHead => false` requires loading
the engine-side `plugins/component-defer.php` first.

```php
public function feed(Zpte\Symfony\Services\ZpteRenderer $zpte): StreamedResponse
{
    $items = [
        ['title' => 'First item'],
        ['title' => 'Second item'],
    ];

    return new StreamedResponse(function () use ($zpte, $items) {
        // onChunk 为 null 时逐块 echo + flush，直通 StreamedResponse
        $zpte->outStream('feed.htm', ['items' => $items]);
    });
}
```

For a pure `defer="event"` template, expose a dedicated SSE endpoint
(`options['emitHead'] => false`) and set the SSE headers:

```php
public function events(Zpte\Symfony\Services\ZpteRenderer $zpte): StreamedResponse
{
    $user = ['name' => 'Tom'];

    $response = new StreamedResponse(function () use ($zpte, $user) {
        $zpte->outStream('events.htm', ['user' => $user], null, ['emitHead' => false]);
    });
    $response->headers->set('Content-Type', 'text/event-stream');
    $response->headers->set('Cache-Control', 'no-cache');
    $response->headers->set('X-Accel-Buffering', 'no'); // 关 Nginx fastcgi_buffering
    return $response;
}
```

In long-running workers (Swoole / RoadRunner / FrankenPHP), clear the stream queue
and render state at each request boundary:

```php
if (function_exists('zpte_defer_reset')) {
    zpte_defer_reset();
}
```

FPM notes: disable `zlib.output_compression` and (with Nginx) `fastcgi_buffering`,
or send `X-Accel-Buffering: no`, so chunks are not buffered by the stack.

## Testing

```bash
composer install   # path repo points to the local engine repo
php tests/RendererTest.php   # 8 cases (real render + stream + container wiring)
```

## Template Syntax

The full syntax reference lives at [zpte.dev](https://zpte.dev/docs/) — native PHP expressions,
is tests, inheritance, fragment caching, trans i18n.

---

[English](#zpte-symfony-bridge) | 中文

# ZPTE Symfony Bridge（中文版）

Symfony 桥：把 [Zandy PHP Template Engine](https://zpte.dev)（ZPTE）作为 Symfony 的渲染服务接入——`.htm` 模板经编译缓存渲染，支持默认转义与沙箱。

## 安装

```bash
composer require zandy/zpte-symfony
```

（引擎与桥均已发布到 Packagist，直接 `composer require` 即可；仅开发未发布版本时才需 VCS/path 仓库。）

## 接入

1. 启用 Bundle（`config/bundles.php`）：

```php
return [
    // …
    Zpte\Symfony\ZpteBundle::class => ['all' => true],
];
```

2. 配置（`config/packages/zpte.yaml`）：

```yaml
zpte:
    views_path: '%kernel.project_dir%/templates'
    cache_path: '%kernel.cache_dir%/zpte'
    default_escape: 'html'   # 生产强烈建议（XSS 兜底）
    validation: true         # 生产可 false（省 15~21% 编译时间）
    sandbox: false           # 用户可写模板必开
```

3. 控制器注入使用：

```php
public function user(Zpte\Symfony\Services\ZpteRenderer $zpte): Response
{
    return new Response($zpte->render('user.htm', ['name' => 'Tom']));
}
```

## 流式渲染

`ZpteRenderer::stream()` 返回惰性 `\Generator`：先产出首屏骨架，`defer` 组件随后分块产出（引擎 v1.22.0）。普通模板只产出单块完整 HTML。使用 `defer` 或 `emitHead => false` 前，必须先在引擎侧加载 `plugins/component-defer.php`。

```php
public function feed(Zpte\Symfony\Services\ZpteRenderer $zpte): StreamedResponse
{
    $items = [
        ['title' => 'First item'],
        ['title' => 'Second item'],
    ];

    return new StreamedResponse(function () use ($zpte, $items) {
        // onChunk 为 null 时逐块 echo + flush，直通 StreamedResponse
        $zpte->outStream('feed.htm', ['items' => $items]);
    });
}
```

纯 `defer="event"` 模板用独立 SSE 端点（`options['emitHead'] => false`），并设置 SSE 头：

```php
public function events(Zpte\Symfony\Services\ZpteRenderer $zpte): StreamedResponse
{
    $user = ['name' => 'Tom'];

    $response = new StreamedResponse(function () use ($zpte, $user) {
        $zpte->outStream('events.htm', ['user' => $user], null, ['emitHead' => false]);
    });
    $response->headers->set('Content-Type', 'text/event-stream');
    $response->headers->set('Cache-Control', 'no-cache');
    $response->headers->set('X-Accel-Buffering', 'no'); // 关 Nginx fastcgi_buffering
    return $response;
}
```

长驻进程（Swoole / RoadRunner / FrankenPHP）在每个请求边界清理流式队列与渲染状态：

```php
if (function_exists('zpte_defer_reset')) {
    zpte_defer_reset();
}
```

FPM 部署注意：关闭 `zlib.output_compression`，并（配合 Nginx 时）关闭 `fastcgi_buffering` 或发送 `X-Accel-Buffering: no`，避免框架层缓冲整块输出。

## 测试

```bash
composer install   # path repo 指向本地引擎仓
php tests/RendererTest.php   # 真渲染 + 流式 + 容器接线 8 例
```

## 模板语法

全部语法见 [zpte.dev](https://zpte.dev/docs/)——原生 PHP 表达式、is 测试、继承、片段缓存、trans i18n。
