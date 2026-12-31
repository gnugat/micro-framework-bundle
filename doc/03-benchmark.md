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

Requests per second for each version of Symfony. The last column is the difference
between MicroFrameworkBundle and Symfony's skeleton.

FrankenPHP is used from Symfony 7.4, as its worker mode is included in the Runtime component since then.
The older versions are served by PHP's built-in web server:
compare their differences with the ones of FrankenPHP, but not their requests per second.

### Classic mode

| Symfony | PHP | Server     | Bundle | Skeleton | MicroFrameworkBundle | Difference |
|---------|-----|------------|--------|---------:|---------------------:|-----------:|
| 8.2     | 8.4 | FrankenPHP | 0.12   |    4 816 |                6 592 |       1.4x |
| 8.1     | 8.4 | FrankenPHP | 0.11   |    4 201 |                6 130 |       1.5x |
| 8.0     | 8.4 | FrankenPHP | 0.10   |    4 662 |                6 562 |       1.4x |
| 7.4     | 8.4 | FrankenPHP | 0.9    |    4 548 |                6 276 |       1.4x |
| 6.4     | 8.1 | Built-in   | 0.8    |    5 537 |                7 483 |       1.4x |
| 5.4     | 8.0 | Built-in   | 0.7    |    5 265 |                6 245 |       1.2x |
| 4.4     | 7.2 | Built-in   | 0.6    |    3 879 |                5 127 |       1.3x |
| 3.4     | 7.1 | Built-in   | 0.5    | <sup>*</sup>2 267 | <sup>**</sup>7 147 |       3.2x |

> **Note**: with Symfony 3.4, the applications don't use the Runtime component, as it requires PHP 7.2. They come from:
>
> * <sup>*</sup>the [Standard Edition](https://github.com/symfony/symfony-standard), which Symfony's skeleton replaced in Symfony 4.0
> * <sup>**</sup>the [Symfony Empty Edition](https://github.com/gnugat/symfony-empty-edition), now deprecated in favour of Symfony's skeleton

### Worker mode

| Symfony | PHP | Server     | Bundle | Skeleton | MicroFrameworkBundle | Difference |
|---------|-----|------------|--------|---------:|---------------------:|-----------:|
| 8.2     | 8.4 | FrankenPHP | 0.12   |   15 500 |               19 695 |       1.3x |
| 8.1     | 8.4 | FrankenPHP | 0.11   |   13 001 |               18 271 |       1.4x |
| 8.0     | 8.4 | FrankenPHP | 0.10   |   14 750 |               20 059 |       1.4x |
| 7.4     | 8.4 | FrankenPHP | 0.9    |   14 066 |               19 535 |       1.4x |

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
| 4.4     | 0.6    |       34 |                   30 |
| 3.4     | 0.5    | <sup>*</sup>87 | <sup>**</sup>19 |

> **Note**: with Symfony 3.4, the applications don't use the Runtime component, as it requires PHP 7.2. They come from:
>
> * <sup>*</sup>the [Standard Edition](https://github.com/symfony/symfony-standard), which Symfony's skeleton replaced in Symfony 4.0
> * <sup>**</sup>the [Symfony Empty Edition](https://github.com/gnugat/symfony-empty-edition), now deprecated in favour of Symfony's skeleton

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
With Symfony 3.4, they come from the Standard Edition and the Empty Edition instead of Symfony's skeleton.

* Symfony: the latest version of each branch on 2026-12-31, installed with Composer's `--with` option
* Standard Edition: v3.4.47. Its dependencies include the 51 packages that `symfony/symfony` replaces
* Empty Edition: v2.1.0, with the Dotenv component added
* MicroFrameworkBundle: 0.5.2, 0.6.1, 0.7.2, 0.8.5, 0.9.13, 0.10.1, 0.11.3 and 0.12.4

From Symfony 7.4, the applications were measured as above, with PHP 8.4.29.

With Symfony 6.4 and lower, they were served by PHP's built-in web server, with the oldest version of PHP
that can run all the applications (8.1.34, 8.0.30, 7.2.34 and 7.1.33), and without displaying and logging PHP errors:

```console
APP_ENV=prod php -d opcache.enable=1 -d display_errors=0 -d log_errors=0 -S 127.0.0.1:8000 -t public
```

They were called by [ab](https://httpd.apache.org/docs/current/programs/ab.html), one request at a time,
three times for 2 seconds or 50 000 requests (the limit of `ab -t`):

```console
ab -t 2 http://127.0.0.1:8000/index.php/hello-world
```

There are some differences between these applications:

* Symfony 4.4: the version 5.4 of the Dotenv and Runtime components was added, as Runtime didn't exist yet
* Symfony 5.4 and lower: the route is in a YAML file, instead of the `#[Route]` attribute
  (or in a `@Route` annotation, with the Standard Edition)
