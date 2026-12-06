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
