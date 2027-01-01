# Benchmark

This page compares three "Hello World" applications:

* flat PHP, as a point of reference
* [Symfony's skeleton](https://github.com/symfony/skeleton), with FrameworkBundle
* Symfony's skeleton, with MicroFrameworkBundle

Requests per second on one CPU core, with Symfony 8.2 and [FrankenPHP](https://frankenphp.dev).
In parentheses, the difference between MicroFrameworkBundle and Symfony's skeleton:

| Application          | Dependencies |   Classic mode |     Worker mode |
|----------------------|-------------:|---------------:|----------------:|
| Flat PHP             |            0 |         32 561 |          41 385 |
| Symfony's skeleton   |           32 |          4 900 |          15 876 |
| MicroFrameworkBundle |           29 | _(1.4x)_ 6 648 | _(1.3x)_ 20 365 |

In classic mode, Symfony starts for each request (as with PHP-FPM).
In [worker mode](02-performance.md#worker-mode), it stays in memory between requests.

> **Note**: the same measure can vary by up to 8%.

## With a database

The difference is smaller in applications that do more than a "Hello World".
For example with a page that lists 20 posts from a SQLite database,
with the code of the [Performance](02-performance.md#database) page:

| Application          |   Classic mode |     Worker mode |
|----------------------|---------------:|----------------:|
| Symfony's skeleton   |          4 149 |          11 592 |
| MicroFrameworkBundle | _(1.3x)_ 5 457 | _(1.2x)_ 13 782 |

## Settings

Requests per second with Symfony 8.2, after enabling preloading, and then JIT
(see [Performance](02-performance.md#php-settings) for how to enable them).
In parentheses, the difference between MicroFrameworkBundle (Bundle) and Symfony's skeleton:

| Settings                   | Skeleton |         Bundle | Skeleton (worker) | Bundle (worker) |
|----------------------------|---------:|---------------:|------------------:|----------------:|
| Default                    |    4 900 | _(1.4x)_ 6 648 |            15 876 | _(1.3x)_ 20 365 |
| Preloading                 |    6 393 | _(1.3x)_ 8 356 |            15 640 | _(1.3x)_ 19 947 |
| JIT (on top of preloading) |    6 286 | _(1.3x)_ 8 329 |            19 115 | _(1.2x)_ 22 422 |

We recommend enabling both. With MicroFrameworkBundle, the application then answers:

* 25% more requests per second in classic mode, with preloading
* 10% more requests per second in worker mode, with JIT

Preloading has no measurable effect in worker mode, as Symfony only loads its classes when it starts.
JIT has none in classic mode.

## Evolution

Requests per second with FrankenPHP, for each version of Symfony since the Runtime component includes its worker mode:

![Requests per second with FrankenPHP, from Symfony 7.4 to 8.2](03-benchmark-evolution.png)

[This article](https://gnugat.github.io/2026/12/09/blazingly-phpast-symfony-82.html) explains where the gains of Symfony 8.2 come from.

Here are the same numbers, with the ones of older versions. In parentheses, the difference between MicroFrameworkBundle (Bundle)
and Symfony's skeleton. Symfony 6.4 and lower are served by PHP's built-in web server:
compare their differences with the ones of FrankenPHP, but not their requests per second.

| Symfony | PHP |          Skeleton |                      Bundle | Skeleton (worker) | Bundle (worker) |
|---------|-----|------------------:|----------------------------:|------------------:|----------------:|
| 8.2     | 8.4 |             4 900 |              _(1.4x)_ 6 648 |            15 876 | _(1.3x)_ 20 365 |
| 8.1     | 8.4 |             4 275 |              _(1.5x)_ 6 222 |            13 347 | _(1.4x)_ 18 732 |
| 8.0     | 8.4 |             4 718 |              _(1.4x)_ 6 707 |            15 304 | _(1.3x)_ 19 992 |
| 7.4     | 8.4 |             4 624 |              _(1.4x)_ 6 408 |            14 515 | _(1.3x)_ 19 453 |
| 6.4     | 8.1 |             5 422 |              _(1.4x)_ 7 417 |                 - |               - |
| 5.4     | 8.0 |             5 081 |              _(1.2x)_ 6 049 |                 - |               - |
| 4.4     | 7.2 |             3 723 |              _(1.3x)_ 4 832 |                 - |               - |
| 3.4     | 7.1 | <sup>*</sup>2 134 | _(3.2x)_ <sup>**</sup>6 823 |                 - |               - |

> **Note**: with Symfony 3.4, the applications don't use the Runtime component, as it requires PHP 7.2. They come from:
>
> * <sup>*</sup>the [Standard Edition](https://github.com/symfony/symfony-standard), which Symfony's skeleton replaced in Symfony 4.0
> * <sup>**</sup>the [Symfony Empty Edition](https://github.com/gnugat/symfony-empty-edition), now deprecated in favour of Symfony's skeleton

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

### With a database

In both applications, install Doctrine DBAL and add the connection, `PostView` and `PostRepository`
from the [Performance](02-performance.md#database) page.

The database has 20 posts, written by 2 users. The controller, with `PostRepository` injected in its constructor, returns:

```php
return new JsonResponse($this->posts->findLatest(20));
```

### Evolution and Dependencies tables

These tables compare the same applications with previous versions of Symfony.
They were created as above, by following the Installation page of each version of MicroFrameworkBundle.
With Symfony 3.4, they come from the Standard Edition and the Empty Edition instead of Symfony's skeleton.

* Symfony: the latest version of each branch on 2026-12-31, installed with Composer's `--with` option
* Standard Edition: v3.4.47. Its dependencies include the 51 packages that `symfony/symfony` replaces
* Empty Edition: v2.1.0, with the Dotenv component added
* MicroFrameworkBundle: 0.5.2, 0.6.2, 0.7.2, 0.8.5, 0.9.13, 0.10.1, 0.11.3 and 0.12.4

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
