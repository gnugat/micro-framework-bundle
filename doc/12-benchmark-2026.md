# Benchmark

This page compares four "Hello World" applications:

* flat PHP, as a point of reference
* [Symfony's skeleton](https://github.com/symfony/skeleton), with Symfony Flex and FrameworkBundle
* the [Symfony Empty Edition](https://github.com/gnugat/symfony-empty-edition), also with FrameworkBundle
* the Symfony Empty Edition, with MicroFrameworkBundle

Requests per second with Symfony 8.2:

| Application          | Dependencies | With OPcache | Without OPcache |
|----------------------|-------------:|-------------:|----------------:|
| Flat PHP             |            0 |       50 219 |          46 200 |
| Symfony's skeleton   |           32 |        5 470 |             111 |
| Empty Edition        |           31 |        6 243 |             125 |
| MicroFrameworkBundle |           28 |        9 682 |             186 |

With MicroFrameworkBundle, the application answers 1.8 times more requests per second
than Symfony's skeleton with OPcache, and 1.7 times more without it.

> **Note**: "Hello World" examples rarely reflect real world applications.
> Once an application queries a database, most of the time is spent there,
> and the difference between frameworks gets smaller.

## Evolution

Requests per second with OPcache, for each version of Symfony. The last column is
the difference between MicroFrameworkBundle and Symfony's skeleton:

| Symfony | Bundle | Skeleton | Empty Edition | MicroFrameworkBundle | Difference |
|---------|--------|---------:|--------------:|---------------------:|-----------:|
| 8.2     | 0.12   |    5 470 |         6 243 |                9 682 |       1.8x |
| 8.1     | 0.11   |    4 667 |         5 300 |                8 992 |       1.9x |
| 8.0     | 0.10   |    5 243 |         5 973 |                9 917 |       1.9x |
| 7.4     | 0.9    |    5 086 |         5 779 |                9 539 |       1.9x |
| 6.4     | 0.8    |    5 523 |         6 384 |                9 970 |       1.8x |
| 5.4     | 0.7    |    6 790 |         8 151 |               10 855 |       1.6x |
| 4.4     | 0.6    |    7 160 |         7 977 |               10 562 |       1.5x |

From Symfony 4.4 to 8.2, the skeleton lost 24% of its requests per second,
and the application with MicroFrameworkBundle lost 8%.

All the versions were measured in the same session, with PHP 8.4. The older ones needed some changes to run on it:

* Symfony 4.4 and 5.4: MicroFrameworkBundle 0.6 and 0.7 require PHP 7, they were installed
  with Composer's `--ignore-platform-req=php` option
* Symfony 4.4 and 5.4: the route is in a YAML file, instead of the `#[Route]` attribute
* Symfony 4.4, 5.4 and 6.4: in the Empty Edition, `AppKernel` has return types and doesn't use `rootDir`,
  `kernel.root_dir` is replaced with `kernel.project_dir`, and `web/app.php` doesn't call `loadClassCache()`

## Measuring

Each application was served by PHP's built-in web server, and called by
[ab](https://httpd.apache.org/docs/current/programs/ab.html), one request at a time,
for 3 seconds or 50 000 requests (the limit of `ab -t`):

```console
APP_ENV=prod php -d opcache.enable=1 -S 127.0.0.1:8000 -t public
ab -t 3 http://127.0.0.1:8000/index.php/hello-world
```

Flat PHP and the applications of each Symfony version were measured one after the other,
three times in a row. The tables give the median.
It was then done again with `opcache.enable=0` for flat PHP and Symfony 8.2.

The cache of the applications was already generated, and the `.env` files were compiled
(the Empty Edition only has one since 8.2.1). Displaying and logging PHP errors was turned off
(`-d display_errors=0 -d log_errors=0`): PHP 8.4 reports deprecations in the code of Symfony 4.4.

Everything ran in the same Docker container, on an Apple M4 Max, with PHP 8.4.29,
and the latest version of each Symfony branch on 2026-12-30 (8.2.3 for Symfony 8.2).

The dependencies are the directories in `vendor`:

```console
find vendor -mindepth 2 -maxdepth 2 -type d | wc -l
```

The next sections explain how the applications were created for Symfony 8.2.

## Flat PHP

```php
<?php
// index.php

echo 'Hello World';
```

## Symfony's skeleton

```console
composer create-project symfony/skeleton:"8.2.*" flex
cd flex
```

With this controller:

```php
<?php
// src/Controller/HelloController.php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HelloController extends AbstractController
{
    #[Route('/hello-world', name: 'app_hello_world')]
    public function world(Request $request): Response
    {
        return new Response('Hello World');
    }
}
```

Then:

```console
composer update -o --no-dev
composer dump-env prod
php bin/console cache:clear --no-debug
```

> **Note**: `dump-env` compiles the `.env` files, so they aren't parsed on each request.
> It also sets the environment to `prod`: it's `dev` by default, which is slower.

## Empty Edition

```console
composer create-project --no-install gnugat/symfony-empty-edition:"~8.2.1" empty
cd empty
```

With the same controller, but without `AbstractController`. Then:

```console
composer update -o --no-dev
bin/console dotenv:dump prod
bin/console cache:clear -e prod --no-debug
```

The page is `http://127.0.0.1:8000/app.php/hello-world`, and the directory to serve is `web`.

> **Note**: Composer installs the latest Symfony 8 packages here. To keep them on 8.2 once
> there's a newer version, add one `--with "symfony/<component>:8.2.*"` option
> for each of them to the `composer update` command.

## MicroFrameworkBundle

Starting again from the Empty Edition and its controller:

```console
composer remove --no-scripts symfony/framework-bundle
composer require --no-scripts gnugat/micro-framework-bundle:^0.12
```

In `config/bundles.php`, `FrameworkBundle` is replaced:

```php
<?php

return [
    Gnugat\MicroFrameworkBundle\GnugatMicroFrameworkBundle::class => ['all' => true],
];
```

In `bin/console`, so is its application:

```diff
-use Symfony\Bundle\FrameworkBundle\Console\Application;
+use Gnugat\MicroFrameworkBundle\Service\KernelApplication as Application;
```

In `config/services.yaml`, the `framework` configuration and the controllers are removed
(controllers with a `#[Route]` attribute are automatically public):

```diff
-framework:
-    router:
-        resource: '%kernel.project_dir%/config/routings/'
-        type: directory
-
 services:
```

```diff
-    App\Controller\:
-        resource: '../src/Controller/'
-        tags: ['controller.service_arguments']
```

Then, after removing the cache that was generated with `FrameworkBundle`:

```console
rm -rf var/cache/*
composer update -o --no-dev
bin/console cache:clear -e prod --no-debug
bin/console cache:warmup -e prod --no-debug
```

## Previous benchmarks

These come from other setups, so their requests per second can't be compared with the ones above:

| Benchmark                         | Compared with             | Difference |
|-----------------------------------|---------------------------|-----------:|
| [2024](11-benchmark-2024.md)      | Symfony's skeleton (7.1)  |       2.2x |
| [2016](10-benchmark-2016.md)      | Symfony Standard Edition  |       4.1x |
