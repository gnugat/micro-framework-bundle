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

From version 7.4, PHP can load classes when it starts, instead of doing it for each request. Symfony generates the list of these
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

## FrankenPHP

[FrankenPHP](https://frankenphp.dev) can be used when `public/index.php` uses the
[Runtime component](https://symfony.com/doc/current/components/runtime.html), see [installation](01-installation.md).

In worker mode, the application stays in memory between requests. With Symfony 5, it needs another package
(from PHP 8.1):

```console
composer require runtime/frankenphp-symfony
```

Then:

```console
APP_RUNTIME='Runtime\FrankenPhpSymfony\Runtime' frankenphp php-server --root public --worker public/index.php
```

The services that keep data have to implement `Symfony\Contracts\Service\ResetInterface`,
as they're used for many requests. Their `reset()` method is then called between them:

```php
<?php

namespace App\Service;

use Symfony\Contracts\Service\ResetInterface;

class Cart implements ResetInterface
{
    private $products = [];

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
