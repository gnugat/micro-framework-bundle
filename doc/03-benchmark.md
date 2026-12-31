# Benchmark

This page compares three "Hello World" applications:

* flat PHP, as a point of reference
* [Symfony's skeleton](https://github.com/symfony/skeleton), with FrameworkBundle
* Symfony's skeleton, with MicroFrameworkBundle

Requests per second on one CPU core, with Symfony 8.2 and [FrankenPHP](https://frankenphp.dev):

| Application          | Dependencies | Classic mode | Worker mode |
|----------------------|-------------:|-------------:|------------:|
| Flat PHP             |            0 |       31 625 |      40 242 |
| Symfony's skeleton   |           32 |        4 946 |      15 993 |
| MicroFrameworkBundle |           29 |        6 734 |      20 449 |

In classic mode, Symfony starts for each request (as with PHP-FPM).
In [worker mode](02-performance.md#worker-mode), it stays in memory between requests.

With MicroFrameworkBundle, the application answers 1.4 times more requests per second than Symfony's skeleton
in classic mode, and 1.3 times more in worker mode.

> **Note**: the framework also counts in applications that do more than a "Hello World".
> For example in [this API with a SQLite database](https://gnugat.github.io/2026/12/09/blazingly-phpast-symfony-82.html)
> (Symfony 8.1, with FrameworkBundle), 12% of the CPU is spent in SQL queries,
> and about 50% in PHP, mostly in the framework.

## Settings

Requests per second with Symfony 8.2, after changing some settings
(see [Performance](02-performance.md) for how to change them).

### Classic mode

| Settings         | Skeleton | MicroFrameworkBundle | Difference |
|------------------|---------:|---------------------:|-----------:|
| As installed     |    4 946 |                6 734 |       1.4x |
| JIT              |    5 014 |                6 920 |       1.4x |
| No error handler |    5 546 |                7 455 |       1.3x |
| Preloading       |    6 410 |                8 533 |       1.3x |
| All of them      |    7 118 |                9 481 |       1.3x |

### Worker mode

| Settings         | Skeleton | MicroFrameworkBundle | Difference |
|------------------|---------:|---------------------:|-----------:|
| As installed     |   15 993 |               20 449 |       1.3x |
| JIT              |   19 669 |               22 034 |       1.1x |
| No error handler |   16 168 |               19 981 |       1.2x |
| Preloading       |   16 124 |               20 352 |       1.3x |
| All of them      |   19 558 |               22 645 |       1.2x |

In worker mode, Symfony only loads its classes and registers its error handler when it starts,
so preloading and disabling the error handler have no measurable effect.

## Evolution

Requests per second for each version of Symfony, since the first long-term support one with the Runtime component.
The last column is the difference between MicroFrameworkBundle and Symfony's skeleton.

### Classic mode

| Symfony | Bundle | Skeleton | MicroFrameworkBundle | Difference |
|---------|--------|---------:|---------------------:|-----------:|
| 8.2     | 0.12   |    4 816 |                6 592 |       1.4x |
| 8.1     | 0.11   |    4 201 |                6 130 |       1.5x |
| 8.0     | 0.10   |    4 662 |                6 562 |       1.4x |
| 7.4     | 0.9    |    4 548 |                6 276 |       1.4x |
| 6.4     | 0.8    |    4 941 |                6 510 |       1.3x |
| 5.4     | 0.7    |    5 937 |                6 823 |       1.1x |

### Worker mode

| Symfony | Bundle | Skeleton | MicroFrameworkBundle | Difference |
|---------|--------|---------:|---------------------:|-----------:|
| 8.2     | 0.12   |   15 500 |               19 695 |       1.3x |
| 8.1     | 0.11   |   13 001 |               18 271 |       1.4x |
| 8.0     | 0.10   |   14 750 |               20 059 |       1.4x |
| 7.4     | 0.9    |   14 066 |               19 535 |       1.4x |
| 6.4     | 0.8    |   14 546 |               19 320 |       1.3x |
| 5.4     | 0.7    |   16 505 |               20 227 |       1.2x |

> **Note**: worker mode is included in the Runtime component since Symfony 7.4.
> Before, it needs the [runtime/frankenphp-symfony](https://github.com/php-runtime/frankenphp-symfony) package.

These applications were measured separately, so the numbers for Symfony 8.2 are slightly different from the ones in the first table.

## Dependencies

Number of dependencies, for each version of Symfony:

| Symfony | Bundle | Skeleton | MicroFrameworkBundle |
|---------|--------|---------:|---------------------:|
| 8.2     | 0.12   |       32 |                   29 |
| 8.1     | 0.11   |       32 |                   29 |
| 8.0     | 0.10   |       31 |                   28 |
| 7.4     | 0.9    |       32 |                   29 |
| 6.4     | 0.8    |       31 |                   28 |
| 5.4     | 0.7    |       33 |                   29 |

## How to reproduce it

### Measuring

Each application was served by FrankenPHP, with [`php.ini-production`](https://github.com/php/php-src/blob/master/php.ini-production).
In classic mode:

```console
APP_ENV=prod frankenphp php-server --listen :8000 --root public
```

And in worker mode:

```console
APP_ENV=prod frankenphp php-server --listen :8000 --root public --worker public/index.php
```

They were called by [wrk](https://github.com/wg/wrk), with 10 connections for 2 seconds:

```console
wrk -t1 -c10 -d2 http://127.0.0.1:8000/hello-world
```

The applications were measured one after the other, three times in a row. The tables give the median.

Everything ran in Docker containers, on an Apple M4 Max, with FrankenPHP 1.14.3, PHP 8.4.29 and Symfony 8.2.3.
FrankenPHP only had one CPU core (`--cpuset-cpus`), and wrk was on other ones.

The dependencies are the directories in `vendor`:

```console
find vendor -mindepth 2 -maxdepth 2 -type d | wc -l
```

### Flat PHP

In classic mode:

```php
<?php
// public/index.php

echo 'Hello World';
```

And in worker mode:

```php
<?php
// public/index.php

$handler = static function (): void {
    echo 'Hello World';
};

while (frankenphp_handle_request($handler)) {
}
```

### Symfony's skeleton

```console
composer create-project symfony/skeleton:"8.2.*" skeleton
cd skeleton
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
bin/console cache:clear
```

### MicroFrameworkBundle

From Symfony's skeleton, follow the [Installation](01-installation.md) page.

Then use the same controller without `AbstractController`, and the same commands as with the skeleton.

### Evolution and Dependencies tables

These tables compare the same applications with previous versions of Symfony.
They were created as above, by following the Installation page of each version of MicroFrameworkBundle.

* PHP: 8.4.29 for all of them, as FrankenPHP needs PHP 8.2 and Symfony 8 needs PHP 8.4
* Symfony: the latest version of each branch on 2026-12-31, installed with Composer's `--with` option
* MicroFrameworkBundle: 0.7.2, 0.8.5, 0.9.13, 0.10.1, 0.11.3 and 0.12.4

There are some differences between them:

* Symfony 6.4 and lower, in worker mode: `runtime/frankenphp-symfony` 1.0.0 was added,
  with the environment variable `APP_RUNTIME=Runtime\FrankenPhpSymfony\Runtime`.
  It isn't counted in the dependencies
* Symfony 5.4: the route is in a YAML file, instead of the `#[Route]` attribute
