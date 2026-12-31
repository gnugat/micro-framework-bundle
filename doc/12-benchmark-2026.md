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

> **Note**: "Hello World" examples rarely reflect real world applications.
> Once an application queries a database, most of the time is spent there,
> and the difference between frameworks gets smaller.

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
| 8.2     | 8.4 | 0.12   |    6 429 |         6 737 |                9 542 |       1.5x |
| 8.1     | 8.4 | 0.11   |    5 379 |         5 291 |                8 787 |       1.6x |
| 8.0     | 8.4 | 0.10   |    6 111 |         6 026 |                9 703 |       1.6x |
| 7.4     | 8.2 | 0.9    |    5 523 |         5 752 |                8 994 |       1.6x |
| 6.4     | 8.1 | 0.8    |    6 264 |         6 527 |                8 919 |       1.4x |
| 5.4     | 8.0 | 0.7    |    5 822 |         5 993 |                7 354 |       1.3x |
| 4.4     | 7.2 | 0.6    |    4 251 |         4 562 |                5 946 |       1.4x |
| 3.4     | 7.1 | 0.5    |    4 874 |         5 693 |                6 926 |       1.4x |

> **Note**: the version of PHP changes too, it's the oldest one that can run the three applications.
> For example with PHP 8.4, the skeleton with Symfony 4.4 answers 65% more requests per second than with PHP 7.2.

The Runtime component wasn't used here, to compare the same thing for each version: the skeleton only has it
since Symfony 5.3. With it, the skeleton answers 13% to 15% fewer requests per second, depending on the version.

## Dependencies

Number of dependencies, for each version of Symfony:

| Symfony | Bundle | Skeleton | Empty Edition | MicroFrameworkBundle |
|---------|--------|---------:|--------------:|---------------------:|
| 8.2     | 0.12   |       32 |            32 |                   29 |
| 8.1     | 0.11   |       32 |            30 |                   27 |
| 8.0     | 0.10   |       31 |            29 |                   26 |
| 7.4     | 0.9    |       32 |            32 |                   29 |
| 6.4     | 0.8    |       31 |            31 |                   28 |
| 5.4     | 0.7    |       33 |            33 |                   29 |
| 4.4     | 0.6    |       33 |            34 |                   30 |
| 3.4     | 0.5    |       22 |            22 |                   18 |

## How to reproduce it

### Measuring

Each application was served by PHP's built-in web server, and called by
[ab](https://httpd.apache.org/docs/current/programs/ab.html), one request at a time,
for 2 seconds or 50 000 requests (the limit of `ab -t`):

```console
APP_ENV=prod php -d opcache.enable=1 -S 127.0.0.1:8000 -t public
ab -t 2 http://127.0.0.1:8000/index.php/hello-world
```

The applications were measured one after the other, three times in a row
(four times from Symfony 3.4 to 7.4, for 1 second). The tables give the median.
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

### Previous versions of Symfony

The Evolution table was measured separately, so its numbers for Symfony 8.2 are slightly different
from the ones in Settings.

These applications were created in the same way, except for the ones with MicroFrameworkBundle:
they come from the Empty Edition, instead of Symfony's skeleton.

* PHP: 8.4.29, 8.2.37, 8.1.34, 8.0.30, 7.2.34 and 7.1.33, from the official Docker images
* Symfony: the latest version of each branch on 2026-12-30, installed with Composer's `--with` option
* Empty Edition: v2.1.0, v4.4.1, v5.4.1, v6.4.1, v7.4.0, v8.0.0 (also used for 8.1) and v8.2.2
* MicroFrameworkBundle: 0.5.2, 0.6.1, 0.7.1, 0.8.4, 0.9.12, 0.10.0, 0.11.2 and 0.12.3

There are some differences between them:

* Symfony 3.4 and 4.4, and the skeleton with 5.4: the route is in a YAML file, instead of the `#[Route]` attribute
* Symfony 4.4: the Empty Edition uses the version 5.4 of the Dotenv and Runtime components
* Symfony 3.4, 8.0 and 8.1: the Empty Edition doesn't have a `.env` file. It was added with the Dotenv component
  to measure the requests per second, but isn't counted in the dependencies

To not use Runtime, `public/index.php` loads the `.env` files and creates the kernel itself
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

## Previous benchmarks

These come from other setups, so their numbers can't be compared with the ones above:

* [2024](11-benchmark-2024.md), with Symfony 7.1
* [2016](10-benchmark-2016.md), with the Symfony Standard Edition
