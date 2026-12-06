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

## Testing

```bash
composer install   # path repo points to the local engine repo
php tests/RendererTest.php   # 5 real-render cases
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

## 测试

```bash
composer install   # path repo 指向本地引擎仓
php tests/RendererTest.php   # 真渲染 5 例
```

## 模板语法

全部语法见 [zpte.dev](https://zpte.dev/docs/)——原生 PHP 表达式、is 测试、继承、片段缓存、trans i18n。
