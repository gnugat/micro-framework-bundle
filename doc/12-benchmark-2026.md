# Benchmark

This page compares four "Hello World" applications:

* flat PHP, as a point of reference
* [Symfony's skeleton](https://github.com/symfony/skeleton), with Symfony Flex and FrameworkBundle
* the [Symfony Empty Edition](https://github.com/gnugat/symfony-empty-edition), also with FrameworkBundle
* the Symfony Empty Edition, with MicroFrameworkBundle

Requests per second with Symfony 8.2:

| Application          | Dependencies | With OPcache | Without OPcache |
|----------------------|-------------:|-------------:|----------------:|
| Flat PHP             |            0 |       50 161 |          46 030 |
| Symfony's skeleton   |           32 |        5 524 |             110 |
| Empty Edition        |           32 |        5 741 |             114 |
| MicroFrameworkBundle |           29 |        8 042 |             154 |

With MicroFrameworkBundle, the application answers 1.5 times more requests per second
than Symfony's skeleton with OPcache, and 1.4 times more without it.

> **Note**: "Hello World" examples rarely reflect real world applications.
> Once an application queries a database, most of the time is spent there,
> and the difference between frameworks gets smaller.

## Settings

Requests per second with OPcache and Symfony 8.2, after changing some settings
(measured separately, so they're slightly different from the ones in the other tables):

| Settings                                     | Skeleton | Empty Edition | MicroFrameworkBundle | Difference |
|----------------------------------------------|---------:|--------------:|---------------------:|-----------:|
| As installed                                 |    5 456 |         5 706 |                7 945 |       1.5x |
| Runtime's error handler disabled             |    6 068 |         6 340 |                8 697 |       1.4x |
| Without the Runtime component                |    6 357 |         6 708 |                9 265 |       1.5x |
| Preloading                                   |    7 201 |         7 491 |                9 663 |       1.3x |
| Preloading, Runtime's error handler disabled |    8 101 |         8 482 |               10 745 |       1.3x |

See Symfony's documentation for how to enable [preloading](https://symfony.com/doc/current/performance.html#use-the-opcache-class-preloading),
and [Production](04-production.md#error-handler) for how to disable the error handler.

## Evolution

Requests per second with OPcache, for each version of Symfony, with the oldest version of PHP
that can run the three applications. The last column is the difference between MicroFrameworkBundle
and Symfony's skeleton:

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

The changes from one row to the next come from both Symfony and PHP. With PHP 8.4,
the skeleton with Symfony 4.4 answers 65% more requests per second than with PHP 7.2,
and the one with 5.4 answers 34% more than with PHP 8.0.

With PHP 8.4 for both, the skeleton gained 10% from Symfony 7.4 to 8.2, and the application
with MicroFrameworkBundle 6%. With preloading, and without checking if the files have changed
(`opcache.validate_timestamps=0`), the skeleton gained 18%.

8.1 is slower than 8.0 and 8.2: 195 PHP files are loaded for this page with the skeleton,
instead of 180 in 8.0 and 183 in 8.2.

The PHP versions are the ones required by Symfony, except for:

* Symfony 5.4: it requires PHP 7.2, but the Empty Edition requires PHP 8.0
* Symfony 4.4: it requires PHP 7.1, but the Empty Edition requires PHP 7.2
* Symfony 3.4: it requires PHP 5.5 and its skeleton PHP 7.0, but Composer 2 can only install the skeleton from PHP 7.1

The Runtime component wasn't used here, to compare the same thing for each version:
the skeleton has it since Symfony 5.3, and the Empty Edition in all the versions used here, except for 3.4, 8.0 and 8.1.
With it, the skeleton answers 13% to 15% fewer requests per second, depending on the version.

The applications with MicroFrameworkBundle come from the Empty Edition. They load the compiled `.env` file,
like the skeleton does. The Empty Edition doesn't have one in 3.4, 8.0 and 8.1, so it was added for these measures,
with the Dotenv component. Without it, the application with MicroFrameworkBundle answers 4% to 5% more requests
per second (measured with PHP 8.4).

And here's the number of dependencies:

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

Except in 3.4, 8.0 and 8.1, the dependencies of the Empty Edition, also used with MicroFrameworkBundle,
include the Dotenv and Runtime components. The skeleton also has them, but only Dotenv in 3.4 and 4.4.
The Dotenv component added in 3.4, 8.0 and 8.1 to measure the requests per second isn't counted.

Symfony 8.0, 8.1 and 8.2 were measured first, and the other versions separately, along with 8.2
to check that its numbers were still the same (they were within 2%). The versions of the Empty Edition are v2.1.0,
v4.4.1, v5.4.1, v6.4.1, v7.4.0, v8.0.0 (also used for 8.1) and v8.2.2. The ones of MicroFrameworkBundle are 0.5.2,
0.6.1, 0.7.1, 0.8.4, 0.9.12, 0.10.0, 0.11.2 and 0.12.3.

Only the Symfony components of each version were installed, with Composer's `--with` option.
There are some differences with the older versions:

* Symfony 3.4 and 4.4, and the skeleton with 5.4: the route is in a YAML file, instead of the `#[Route]` attribute
* Symfony 4.4: the Empty Edition uses the version 5.4 of the Dotenv and Runtime components

To not use Runtime, `public/index.php` loads the `.env` files and creates the kernel itself:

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

## Measuring

Each application was served by PHP's built-in web server, and called by
[ab](https://httpd.apache.org/docs/current/programs/ab.html), one request at a time,
for 2 seconds or 50 000 requests (the limit of `ab -t`):

```console
APP_ENV=prod php -d opcache.enable=1 -S 127.0.0.1:8000 -t public
ab -t 2 http://127.0.0.1:8000/index.php/hello-world
```

Flat PHP and the applications of each Symfony version were measured one after the other,
three times in a row (four times from Symfony 3.4 to 7.4, for 1 second). The tables give the median.
It was then done again for Symfony 8.2, with the settings and with `opcache.enable=0`.

The cache of the applications was already generated, and the `.env` files were compiled.
Displaying and logging PHP errors was turned off (`-d display_errors=0 -d log_errors=0`).

Everything ran in Docker containers, on an Apple M4 Max, with PHP 8.4.29 (and 8.2.37, 8.1.34, 8.0.30, 7.2.34
and 7.1.33 in the evolution table, from the official Docker images),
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
composer create-project --no-install gnugat/symfony-empty-edition:8.2.2 empty
cd empty
```

With the same controller, but without `AbstractController`. Then:

```console
composer update -o --no-dev
bin/console dotenv:dump prod
bin/console cache:clear -e prod --no-debug
```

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

In `config/services.yaml`, the `framework` configuration is removed:

```diff
-framework:
-    secret: '%env(APP_SECRET)%'
-    router:
-        resource: '%kernel.project_dir%/config/routings/'
-        type: directory
-        default_uri: '%env(DEFAULT_URI)%'
-
-when@test:
-    framework:
-        test: true
-
 services:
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
