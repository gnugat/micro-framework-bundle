# Benchmark

This page compares three "Hello World" applications:

* flat PHP, as a point of reference
* [Symfony's skeleton](https://github.com/symfony/skeleton), with FrameworkBundle
* Symfony's skeleton, with MicroFrameworkBundle

Requests per second with Symfony 8.2:

| Application          | Dependencies | With OPcache | Without OPcache |
|----------------------|-------------:|-------------:|----------------:|
| Flat PHP             |            0 |       55 069 |          50 524 |
| Symfony's skeleton   |           32 |        5 645 |             113 |
| MicroFrameworkBundle |           29 |        7 826 |             157 |

With MicroFrameworkBundle, the application answers 1.4 times more requests per second
than Symfony's skeleton, with and without OPcache.

> **Note**: the framework also counts in applications that do more than a "Hello World".
> For example in [this API with a SQLite database](https://gnugat.github.io/2026/12/09/blazingly-phpast-symfony-82.html)
> (Symfony 8.1, with FrameworkBundle), 12% of the CPU is spent in SQL queries,
> and about 50% in PHP, mostly in the framework.

## Settings

Requests per second with OPcache and Symfony 8.2, after changing some settings:

| Settings                     | Skeleton | MicroFrameworkBundle | Difference |
|------------------------------|---------:|---------------------:|-----------:|
| As installed                 |    5 645 |                7 826 |       1.4x |
| No error handler             |    6 223 |                8 758 |       1.4x |
| Preloading                   |    7 360 |                9 776 |       1.3x |
| Preloading, no error handler |    8 406 |               11 237 |       1.3x |

See Symfony's documentation for how to enable [preloading](https://symfony.com/doc/current/performance.html#use-the-opcache-class-preloading),
and [Production](04-production.md#error-handler) for how to disable the error handler.

## Evolution

Requests per second with OPcache, for each version of Symfony. The last column is the difference
between MicroFrameworkBundle and Symfony's skeleton:

| Symfony | PHP | Bundle | Skeleton | MicroFrameworkBundle | Difference |
|---------|-----|--------|---------:|---------------------:|-----------:|
| 8.2     | 8.4 | 0.12   |    5 548 |                7 764 |       1.4x |
| 8.1     | 8.4 | 0.11   |    4 714 |                7 176 |       1.5x |
| 8.0     | 8.4 | 0.10   |    5 356 |                7 806 |       1.5x |
| 7.4     | 8.2 | 0.9    |    4 935 |                7 468 |       1.5x |
| 6.4     | 8.1 | 0.8    |    5 537 |                7 483 |       1.4x |
| 5.4     | 8.0 | 0.7    |    5 265 |                6 245 |       1.2x |
| 4.4     | 7.2 | 0.6    |    3 879 |                5 127 |       1.3x |
| 3.4     | 7.1 | 0.5    | <sup>*</sup>2 267 | <sup>**</sup>7 147 |       3.2x |

> **Note**: with Symfony 3.4, the applications don't use the Runtime component, as it requires PHP 7.2. They come from:
>
> * <sup>*</sup>the [Standard Edition](https://github.com/symfony/symfony-standard), which Symfony's skeleton replaced in Symfony 4.0
> * <sup>**</sup>the [Symfony Empty Edition](https://github.com/gnugat/symfony-empty-edition), now deprecated in favour of Symfony's skeleton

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

Each application was served by PHP's built-in web server, and called by
[ab](https://httpd.apache.org/docs/current/programs/ab.html), one request at a time,
for 2 seconds or 50 000 requests (the limit of `ab -t`):

```console
APP_ENV=prod php -d opcache.enable=1 -S 127.0.0.1:8000 -t public
ab -t 2 http://127.0.0.1:8000/index.php/hello-world
```

The applications were measured one after the other, three times in a row. The tables give the median.
Displaying and logging PHP errors was turned off (`-d display_errors=0 -d log_errors=0`).

Everything ran in Docker containers, on an Apple M4 Max, with PHP 8.4.29 and Symfony 8.2.3.

The dependencies are the directories in `vendor`:

```console
find vendor -mindepth 2 -maxdepth 2 -type d | wc -l
```

### Flat PHP

```php
<?php
// public/index.php

echo 'Hello World';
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

* PHP: the oldest version that can run all the applications (8.4.29, 8.2.37, 8.1.34, 8.0.30, 7.2.34 and 7.1.33),
  from the official Docker images
* Symfony: the latest version of each branch on 2026-12-31, installed with Composer's `--with` option
* Standard Edition: v3.4.47. Its dependencies include the 51 packages that `symfony/symfony` replaces
* Empty Edition: v2.1.0, with the Dotenv component added
* MicroFrameworkBundle: 0.5.2, 0.6.1, 0.7.2, 0.8.5, 0.9.13, 0.10.1, 0.11.3 and 0.12.4

There are some differences between them:

* Symfony 4.4: the version 5.4 of the Dotenv and Runtime components was added, as Runtime didn't exist yet
* Symfony 5.4 and lower: the route is in a YAML file, instead of the `#[Route]` attribute
  (or in a `@Route` annotation, with the Standard Edition)
