# Production

## Cache

When deploying, set the `APP_ENV=prod` and `APP_DEBUG=0` environment variables. Then compile
the `.env` files, so they aren't parsed on each request, and create the cache:

```console
composer dump-env prod
bin/console cache:clear
bin/console cache:warmup
```

To create the cache with each `composer install`, add its commands to `composer.json`
(Symfony Flex removes `cache:clear` from it along with `FrameworkBundle`):

```json
{
    "scripts": {
        "auto-scripts": {
            "cache:clear": "symfony-cmd",
            "cache:warmup": "symfony-cmd"
        }
    }
}
```

The container and the routes are written in the build directory, which is the same as the cache directory
by default. To use another one, override `getBuildDir()` in the kernel.

## Preloading

PHP can load classes when it starts, instead of doing it for each request. Symfony generates the list of these
classes with the container. It's loaded by `config/preload.php`, which is in `symfony/skeleton`.
If your application doesn't have it, create it:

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

The Runtime component registers Symfony's error handler on each request, to log PHP warnings and to display
fatal errors. The [error pages](20-incompatibility.md#error-pages) don't need it, so it can be disabled in `composer.json`,
to handle about 10% more requests on a "Hello World":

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

## FrankenPHP

[FrankenPHP](https://frankenphp.dev) can be used when `public/index.php` uses the
[Runtime component](https://symfony.com/doc/current/components/runtime.html), see [installation](01-installation.md).

[Symfony Docker](https://github.com/dunglas/symfony-docker) has development and production images with FrankenPHP.
The production one doesn't start without `config/preload.php`. For it to have classes to preload,
add the cache commands to `composer.json` (see [Cache](#cache)).

In worker mode, the application stays in memory between requests:

```console
frankenphp php-server --root public --worker public/index.php
```

The services that keep data have to implement `Symfony\Contracts\Service\ResetInterface`,
as they're used for many requests. Their `reset()` method is then called between them:

```php
<?php

declare(strict_types=1);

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
