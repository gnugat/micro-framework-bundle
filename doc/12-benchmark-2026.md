# Benchmark

This page compares four "Hello World" applications:

* flat PHP, as a point of reference
* [Symfony's skeleton](https://github.com/symfony/skeleton), with FrameworkBundle
* the [Symfony Empty Edition](https://github.com/gnugat/symfony-empty-edition), also with FrameworkBundle
* Symfony's skeleton, with MicroFrameworkBundle

Requests per second with Symfony 8.2:

| Application          | Dependencies | With OPcache | Without OPcache |
|----------------------|-------------:|-------------:|----------------:|
| Flat PHP             |            0 |       55 069 |          50 524 |
| Symfony's skeleton   |           32 |        5 645 |             113 |
| Empty Edition        |           32 |        5 807 |             117 |
| MicroFrameworkBundle |           29 |        7 826 |             157 |

With MicroFrameworkBundle, the application answers 1.4 times more requests per second
than Symfony's skeleton, with and without OPcache.

> **Note**: the framework also counts in applications that do more than a "Hello World".
> For example in [this API with a SQLite database](https://gnugat.github.io/2026/12/09/blazingly-phpast-symfony-82.html)
> (Symfony 8.1, with FrameworkBundle), 12% of the CPU is spent in SQL queries,
> and about 50% in PHP, mostly in the framework.

## Settings

Requests per second with OPcache and Symfony 8.2, after changing some settings:

| Settings                     | Skeleton | Empty Edition | MicroFrameworkBundle | Difference |
|------------------------------|---------:|--------------:|---------------------:|-----------:|
| As installed                 |    5 645 |         5 807 |                7 826 |       1.4x |
| No error handler             |    6 223 |         6 512 |                8 758 |       1.4x |
| No Runtime component         |    6 615 |         6 889 |                9 553 |       1.4x |
| Preloading                   |    7 360 |         7 741 |                9 776 |       1.3x |
| Preloading, no error handler |    8 406 |         8 734 |               11 237 |       1.3x |

See Symfony's documentation for how to enable [preloading](https://symfony.com/doc/current/performance.html#use-the-opcache-class-preloading),
and [Production](04-production.md#error-handler) for how to disable the error handler.

## Evolution

Requests per second with OPcache, for each version of Symfony. The last column is the difference
between MicroFrameworkBundle and Symfony's skeleton:

| Symfony | PHP | Bundle | Skeleton | Empty Edition | MicroFrameworkBundle | Difference |
|---------|-----|--------|---------:|--------------:|---------------------:|-----------:|
| 8.2     | 8.4 | 0.12   |    5 463 |         5 723 |                7 604 |       1.4x |
| 8.1     | 8.4 | 0.11   |    4 630 |         4 836 |                7 134 |       1.5x |
| 8.0     | 8.4 | 0.10   |    5 251 |         5 482 |                7 882 |       1.5x |
| 7.4     | 8.2 | 0.9    |    4 860 |         5 032 |                7 536 |       1.6x |
| 6.4     | 8.1 | 0.8    |    5 472 |         5 527 |                7 443 |       1.4x |
| 5.4     | 8.0 | 0.7    |    5 194 |         5 294 |                6 203 |       1.2x |
| 4.4     | 7.2 | 0.6    |    3 842 |         4 082 |                5 118 |       1.3x |
| 3.4     | 7.1 | 0.5    |    4 956 |         5 770 |                7 067 |       1.4x |

> **Note**: the version of PHP changes too, it's the oldest one that can run the three applications.
> For example with PHP 8.4, the skeleton with Symfony 4.4 answers 64% more requests per second than with PHP 7.2.

All the applications use the Runtime component, except for the ones with Symfony 3.4, as the component requires PHP 7.2.
Without it, the numbers are higher (see [Settings](#settings)).

## Dependencies

Number of dependencies, for each version of Symfony:

| Symfony | Bundle | Skeleton | Empty Edition | MicroFrameworkBundle |
|---------|--------|---------:|--------------:|---------------------:|
| 8.2     | 0.12   |       32 |            32 |                   29 |
| 8.1     | 0.11   |       32 |            32 |                   29 |
| 8.0     | 0.10   |       31 |            31 |                   28 |
| 7.4     | 0.9    |       32 |            32 |                   29 |
| 6.4     | 0.8    |       31 |            31 |                   28 |
| 5.4     | 0.7    |       33 |            33 |                   29 |
| 4.4     | 0.6    |       34 |            34 |                   30 |
| 3.4     | 0.5    |       22 |            23 |                   19 |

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

### Empty Edition

```console
composer create-project --no-install gnugat/symfony-empty-edition:8.2.2 empty
cd empty
```

With the same controller, but without `AbstractController`. Then:

```console
composer update -o --no-dev
bin/console dotenv:dump prod
bin/console cache:clear -e prod --no-debug
```

### MicroFrameworkBundle

From Symfony's skeleton, follow the [Installation](01-installation.md) page.

Then use the same controller without `AbstractController`, and the same commands as with the skeleton.

### Without the Runtime component

For the Settings table, `public/index.php` loads the `.env` files and creates the kernel itself
(`App\AppKernel` in the Empty Edition):

```php
<?php

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Request;

require_once __DIR__.'/../vendor/autoload.php';

(new Dotenv())->bootEnv(__DIR__.'/../.env');

$kernel = new Kernel($_SERVER['APP_ENV'], (bool) $_SERVER['APP_DEBUG']);
$request = Request::createFromGlobals();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
```

### Previous versions of Symfony

The Evolution table was measured separately, so its numbers for Symfony 8.2 are slightly different
from the ones in Settings.

These applications were created in the same way, except for the ones with MicroFrameworkBundle:
they come from the Empty Edition, instead of Symfony's skeleton.

* PHP: 8.4.29, 8.2.37, 8.1.34, 8.0.30, 7.2.34 and 7.1.33, from the official Docker images
* Symfony: the latest version of each branch on 2026-12-31, installed with Composer's `--with` option
* Empty Edition: v2.1.0, v4.4.1, v5.4.1, v6.4.1, v7.4.0, v8.0.0 (also used for 8.1) and v8.2.2
* MicroFrameworkBundle: 0.5.2, 0.6.1, 0.7.2, 0.8.5, 0.9.13, 0.10.1, 0.11.3 and 0.12.4

There are some differences between them:

* Symfony 3.4 and 4.4, and the skeleton with 5.4: the route is in a YAML file, instead of the `#[Route]` attribute
* Symfony 4.4: the version 5.4 of the Dotenv and Runtime components is used. They come with the Empty Edition,
  and were added to the skeleton
* Symfony 8.0 and 8.1: the Dotenv and Runtime components were added to the Empty Edition, with `public/index.php` from v8.2.2
* Symfony 3.4: only the Dotenv component was added to the Empty Edition

## Previous benchmarks

These come from other setups, so their numbers can't be compared with the ones above:

* [2024](11-benchmark-2024.md), with Symfony 7.1
* [2016](10-benchmark-2016.md), with the Symfony Standard Edition
