# Performance

Here's how to handle more requests, first with settings, then by changing the code.

These gains come from [an API with a SQLite database](https://gnugat.github.io/2026/11/06/blazingly-phpast-symfony-81.html)
(with Symfony 8.1, FrameworkBundle and Doctrine). Each step was measured on top of the previous ones:

| Step                                                | Classic mode | Worker mode |
|-----------------------------------------------------|-------------:|------------:|
| [OPcache settings](#php-settings)                   |          +3% |         +2% |
| [Preloading](#php-settings)                         |         +21% |         +3% |
| [JIT](#php-settings)                                |          +7% |        +30% |
| [Read models instead of entities](#database)        |         +25% |        +58% |
| [JsonStreamer instead of Serializer](#json)         |         +18% |        +40% |
| [Reading with SQL instead of DQL](#database)        |         +15% |        +23% |
| [Persistent connections](#database)                 |         +41% |         +2% |
| [Writing with SQL, and removing the ORM](#database) |         +30% |        +12% |

In classic mode, Symfony starts for each request (as with PHP-FPM).
In [worker mode](#worker-mode), it stays in memory between requests.

## Deployment

Install the dependencies without the development ones, which also creates the cache,
then compile the `.env` files so they aren't parsed on each request:

```console
export APP_ENV=prod
composer install --no-dev --optimize-autoloader
composer dump-env prod
```

> **Note**: without Symfony Flex, create the cache with `bin/console cache:clear`,
> and compile the `.env` files with [`bin/console dotenv:dump`](01-installation.md#without-symfony-flex).

## PHP settings

Start from [`php.ini-production`](https://github.com/php/php-src/blob/master/php.ini-production), and add:

```ini
; Don't check if the files have changed: restart PHP after each deployment
opcache.validate_timestamps=0

; Load the classes that Symfony uses when PHP starts, instead of on each request
opcache.preload=/path/to/project/config/preload.php
; Only needed when PHP is started by root
opcache.preload_user=www-data

; Compile the code that runs the most to machine code
opcache.jit=tracing
```

## Worker mode

With [FrankenPHP](https://frankenphp.dev), the application can stay in memory between requests:

```console
frankenphp php-server --root public --worker public/index.php
```

Before any other optimisation, the API answers 3 times more requests with it (114 per second instead of 38).

[Symfony Docker](https://github.com/dunglas/symfony-docker) has development and production images with FrankenPHP.

> **Note**: in worker mode, the services that keep data have to
> [be reset between requests](https://symfony.com/doc/current/service_container.html#resetting-services).

## Database

* To display data, select only what's needed in a single query, and put it in a small class (a "read model").
  With entities, Doctrine creates more objects, and often sends more queries (e.g. one per post, to get its author)
* Write these queries in SQL, so that Doctrine doesn't have to translate them from DQL
* In classic mode, keep the connection open between requests, with the `PDO::ATTR_PERSISTENT` option
* Once all the queries are in SQL, remove the ORM: Doctrine DBAL or PDO are enough

## JSON

With the JsonStreamer component, Symfony generates the PHP code that writes the JSON of each class
when it creates the cache. To install it:

```console
composer require symfony/json-streamer
```

Add `Symfony\Component\JsonStreamer\JsonStreamerBundle` to `config/bundles.php`, and `#[JsonStreamable]` to the read model:

```php
<?php

declare(strict_types=1);

namespace App\View;

use Symfony\Component\JsonStreamer\Attribute\JsonStreamable;

#[JsonStreamable]
class PostView
{
    public function __construct(
        public int $id,
        public string $title,
    ) {
    }
}
```

Then in the controller, with `Symfony\Component\JsonStreamer\StreamWriterInterface` injected in its constructor:

```php
$json = (string) $this->jsonStreamWriter->write($post, Type::object(PostView::class));

return JsonResponse::fromJsonString($json);
```

> **Note**: `Type` is `Symfony\Component\TypeInfo\Type`.

## Error handler

On each request, the Runtime component registers Symfony's error handler.
It can be disabled, to save about 15 µs per request (10% of a "Hello World"):

```console
composer config --json extra.runtime.error_handler false
composer dump-autoload
```

Without it:

* fatal errors (e.g. no memory left) display a blank page
* PHP warnings are written in the logs of PHP, instead of the ones of the application
* in development, PHP warnings don't display an error page anymore
