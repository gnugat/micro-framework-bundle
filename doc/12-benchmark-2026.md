# Benchmark - 2026

This page compares four "Hello World" applications, the last three with Symfony 8.1, then 8.0:

* flat PHP, as a point of reference
* [Symfony's skeleton](https://github.com/symfony/skeleton), with Symfony Flex and FrameworkBundle
* the [Symfony Empty Edition](https://github.com/gnugat/symfony-empty-edition), also with FrameworkBundle
* the Symfony Empty Edition, with MicroFrameworkBundle

With Symfony 8.1:

| Application          | Dependencies | Requests per second (OPcache) | Requests per second (no OPcache) |
|----------------------|-------------:|------------------------------:|---------------------------------:|
| Flat PHP             |            0 |                        55 615 |                           49 993 |
| Symfony's skeleton   |           32 |                         4 424 |                              113 |
| Empty Edition        |           30 |                         5 354 |                              131 |
| MicroFrameworkBundle |           27 |                         9 263 |                              191 |

With Symfony 8.0:

| Application          | Dependencies | Requests per second (OPcache) | Requests per second (no OPcache) |
|----------------------|-------------:|------------------------------:|---------------------------------:|
| Flat PHP             |            0 |                        55 615 |                           49 993 |
| Symfony's skeleton   |           31 |                         5 023 |                              125 |
| Empty Edition        |           29 |                         6 186 |                              146 |
| MicroFrameworkBundle |           26 |                        10 349 |                              216 |

With MicroFrameworkBundle, the application answers 2 times more requests per second
than Symfony's skeleton with OPcache, and 1.7 times more without it, in both versions.

The three Symfony applications answer 10 to 13% fewer requests per second with 8.1 than with 8.0.
The additional dependency in 8.1 is `symfony/polyfill-deepclone`.

> **Note**: "Hello World" examples rarely reflect real world applications.
> Once an application queries a database, most of the time is spent there,
> and the difference between frameworks gets smaller.

## Measuring

Each application was served by PHP's built-in web server, and called by
[ab](https://httpd.apache.org/docs/current/programs/ab.html), one request at a time,
for 3 seconds or 50 000 requests (the limit of `ab -t`):

```console
APP_ENV=prod SYMFONY_ENV=prod php -d opcache.enable=1 -S 127.0.0.1:8000 -t public
ab -t 3 http://127.0.0.1:8000/index.php/hello-world
```

Flat PHP, the three applications with 8.0 and the three with 8.1 were measured
one after the other, three times in a row.
The table gives the median. It was then done again with `opcache.enable=0`.

Everything ran in the same Docker container, on an Apple M4 Max, with PHP 8.4.29,
Symfony 8.1.15 with MicroFrameworkBundle 0.11.0, and Symfony 8.0.15 with MicroFrameworkBundle 0.10.0.

The dependencies are the directories in `vendor`:

```console
find vendor -mindepth 2 -maxdepth 2 -type d | wc -l
```

> **Note**: these numbers can't be compared with the ones from [2024](11-benchmark-2024.md),
> which come from another setup.

The commands below are for Symfony 8.1, see [Symfony 8.0](#symfony-80) for the differences.

## Flat PHP

```php
<?php
// index.php

echo 'Hello World';
```

## Symfony's skeleton

```console
composer create-project symfony/skeleton:"8.1.*" flex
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
APP_ENV=prod php bin/console cache:clear --no-debug
```

> **Note**: the skeleton is in the `dev` environment by default, which is slower:
> `APP_ENV=prod` is also needed when starting the web server.

## Empty Edition

```console
composer create-project --no-install gnugat/symfony-empty-edition:"8.0.*" empty
cd empty
```

With the same controller, but without `AbstractController`. Then:

```console
composer update -o --no-dev
bin/console cache:clear -e prod --no-debug
```

The page is `http://127.0.0.1:8000/app.php/hello-world`, and the directory to serve is `web`.

> **Note**: Composer installs the latest Symfony 8 packages here. For this benchmark
> they've all been kept on 8.1, with one `--with "symfony/<component>:8.1.*"` option
> for each of them in the `composer update` command.

## MicroFrameworkBundle

Starting again from the Empty Edition and its controller:

```console
composer remove --no-scripts symfony/framework-bundle
composer require --no-scripts gnugat/micro-framework-bundle:^0.11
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

## Symfony 8.0

The applications with Symfony 8.0 were created with the same commands, except for:

* `symfony/skeleton:"8.0.*"`, and the `--with "symfony/<component>:8.0.*"` options
* `gnugat/micro-framework-bundle:^0.10`, as Symfony 8.0 isn't supported by 0.11

With MicroFrameworkBundle 0.10, controllers have to be marked as public in `config/services.yaml`:

```diff
     App\Controller\:
         resource: '../src/Controller/'
-        tags: ['controller.service_arguments']
+        public: true
```

At the time of writing, the 8.0 versions of some Symfony components have known vulnerabilities,
which are fixed in Symfony 8.1 and 8.2. Composer refuses to install them by default:
set the `COMPOSER_NO_SECURITY_BLOCKING=1` environment variable to reproduce this benchmark,
and use Symfony 8.1 or higher for your applications.
