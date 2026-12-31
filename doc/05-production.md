# Production

## Cache

When deploying, set the `APP_ENV=prod` and `APP_DEBUG=0` environment variables, then create the cache:

```console
bin/console cache:clear
bin/console cache:warmup
```

The container and the routes are written in the build directory, which is the same as the cache directory
by default. To use another one, override `getBuildDir()` in the kernel.

## Preloading

PHP can load classes when it starts, instead of doing it for each request. Symfony generates the list of these
classes with the container, so create `config/preload.php`:

```php
<?php

if (is_file(dirname(__DIR__).'/var/cache/prod/App_KernelProdContainer.preload.php')) {
    require dirname(__DIR__).'/var/cache/prod/App_KernelProdContainer.preload.php';
}
```

Then set it in `php.ini`:

```ini
opcache.preload=/path/to/my_project_directory/config/preload.php
opcache.preload_user=www-data
```

PHP has to be restarted after each deployment.

## Error handler

On each request, the Runtime component registers Symfony's error handler. When `http_kernel.handle_all_throwables`
is `true`, it can be disabled in `composer.json`, to handle more requests:

```json
{
    "extra": {
        "runtime": {
            "error_handler": false
        }
    }
}
```

Run `composer dump-autoload` after changing it.

The [error pages](04-http.md) are still displayed for exceptions, but without the error handler:

* fatal errors (e.g. no memory left) display a blank page
* PHP warnings are written in the logs of PHP, instead of the ones of the application
* in development, PHP warnings don't display an error page anymore

## FrankenPHP

[FrankenPHP](https://frankenphp.dev) can be used when `public/index.php` uses the
[Runtime component](https://symfony.com/doc/current/components/runtime.html), see [installation](01-installation.md).

In worker mode, the application stays in memory between requests. It needs the version 7.4 of the Runtime component,
which can be used with Symfony 6.4 (from PHP 8.2):

```console
composer require "symfony/runtime:^7.4"
```

Then:

```console
frankenphp php-server --root public --worker public/index.php
```

The services that keep data have to implement `Symfony\Contracts\Service\ResetInterface`,
as they're used for many requests. Their `reset()` method is then called between them:

```php
<?php

namespace App\Service;

use Symfony\Contracts\Service\ResetInterface;

class Cart implements ResetInterface
{
    private array $products = [];

    public function add(string $product): void
    {
        $this->products[] = $product;
    }

    public function reset(): void
    {
        $this->products = [];
    }
}
```
