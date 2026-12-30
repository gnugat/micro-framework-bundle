# Production

## Cache

When deploying, set the `APP_ENV=prod` and `APP_DEBUG=0` environment variables, then create the cache:

```console
bin/console cache:clear
bin/console cache:warmup
```

The container and the routes are written in the cache directory: `var/cache/prod` by default.

## Preloading

From version 7.4, PHP can load classes when it starts, instead of doing it for each request. Symfony generates the list of these
classes with the container, so create `config/preload.php`:

```php
<?php

if (is_file(dirname(__DIR__).'/var/cache/prod/srcApp_KernelProdContainer.preload.php')) {
    require dirname(__DIR__).'/var/cache/prod/srcApp_KernelProdContainer.preload.php';
}
```

Then set it in `php.ini`:

```ini
opcache.preload=/path/to/my_project_directory/config/preload.php
opcache.preload_user=www-data
```

PHP has to be restarted after each deployment.

The name of the file starts with the directory of the kernel (`src`), followed by its class.

## FrankenPHP

[FrankenPHP](https://frankenphp.dev) can run the application:

```console
frankenphp php-server --root public
```

Its worker mode, where the application stays in memory between requests, needs Symfony 5.4:
it's described in the documentation of the version 0.7 of `MicroFrameworkBundle`.

## Services that keep data

When the same kernel handles many requests (e.g. in functional tests), the services that keep data
have to implement `Symfony\Contracts\Service\ResetInterface`. Their `reset()` method is then called between requests:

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
