# Performance

Here are some bits and bobs on how to soup up your Symfony app.

They come from [a micro blogging API, made for a public performance challenge](https://gnugat.github.io/2026/11/06/blazingly-phpast-symfony-81.html),
where each step was measured on top of the previous ones.

These are the requests per second after each step, measured again on one CPU core, as for the [Benchmark](03-benchmark.md) page:

![Requests per second after each step: from 2 160 to 13 964 in worker mode, and from 959 to 3 937 in classic mode](02-performance-steps.png)

<details markdown="1">
<summary>Gains of each step</summary>

| Step                                                      | Classic mode | Worker mode |
|-----------------------------------------------------------|-------------:|------------:|
| [OPcache settings](#php-settings)                         |          +1% |         +1% |
| [Preloading](#php-settings)                               |         +14% |         +3% |
| [JIT](#php-settings)                                      |         +14% |        +48% |
| [Read models instead of entities](#database)              |         +24% |        +65% |
| [JsonStreamer instead of Serializer](#json)               |         +22% |        +40% |
| [Reading with SQL instead of DQL](#database)              |          +9% |        +22% |
| [Persistent connections](#database)                       |         +38% |          0% |
| [Writing with SQL, and removing the ORM](#database)       |         +21% |        +12% |
| [No Serializer and Validator for requests](#request-body) |          +4% |         +9% |
| [Reusing prepared statements](#database)                  |          -1% |         +6% |
| [Writing JSON with the database][sqlite-json]             |          +1% |         +3% |
| [Sending all requests to Symfony](#worker-mode)           |          +3% |         +9% |
| [Using the firewall only where needed](#security)         |          +5% |         +2% |

[sqlite-json]: https://gnugat.github.io/2026/11/06/blazingly-phpast-symfony-81.html#sqlite-writes-the-json

</details>

In classic mode, Symfony starts for each request (as with PHP-FPM).
In [worker mode](#worker-mode), it stays in memory between requests.

> **Note**: the same measure can vary by up to 8%.

## Deployment

Install the dependencies without the development ones, then compile the `.env` files:

```console
export APP_ENV=prod
composer install --no-dev --optimize-autoloader
composer dump-env prod
```

The first command also creates Symfony's cache, with the `cache:clear` script from the [Installation](01-installation.md) page.

In classic mode, on a page that lists 20 posts:

* with the optimised autoloader, Composer doesn't look for the file of each class anymore: 62% more requests
* with the compiled `.env` files, Symfony doesn't parse them anymore: 8% more requests

In worker mode, this is only done when Symfony starts, so there's no measurable gain.

> **Note**: without Symfony Flex, create the cache with `bin/console cache:clear`,
> and compile the `.env` files with [`bin/console dotenv:dump`](01-installation.md#without-symfony-flex).

## PHP settings

PHP's default settings are for development, for example it displays its errors.
Start from [`php.ini-production`](https://github.com/php/php-src/blob/master/php.ini-production), and add:

```ini
; Don't check if the files have changed: restart PHP after each deployment
opcache.validate_timestamps=0

; Load Symfony's classes when PHP starts, instead of on each request
opcache.preload=/path/to/project/config/preload.php
; Only needed when PHP is started by root
opcache.preload_user=www-data

; Compile the code that runs the most to machine code
opcache.jit=tracing
```

A page that lists 20 posts then answered 19% more requests in classic mode, with preloading,
and 15% more in worker mode, with JIT.

[Create Symfony's cache](#deployment) before starting PHP: without it nothing is preloaded, and there's no error.

> **Note**: check that OPcache is enabled with `php -m`. Without it, this page answered 50 times fewer requests in classic mode.

## Worker mode

With [FrankenPHP](https://frankenphp.dev), the application can be started in classic mode:

```console
frankenphp php-server --listen :8000 --root public
```

Or in worker mode, to stay in memory between requests:

```console
frankenphp php-server --listen :8000 --root public --worker public/index.php
```

In worker mode, the API answers 2.3 times more requests before any other optimisation, and 3.5 times more after all of them.

Restart FrankenPHP after each deployment, as the code also stays in memory.
In development, add `--watch` to restart the application after each change.

[Symfony Docker](https://github.com/dunglas/symfony-docker) has development and production images with FrankenPHP.

> **Note**: in worker mode, services also keep their data between requests. To clear it, implement
> [`Symfony\Contracts\Service\ResetInterface`](https://symfony.com/doc/current/service_container.html#resetting-services):
> Symfony calls its `reset()` method between requests.

For each request, FrankenPHP first looks for a static file in `public/`.
If the application doesn't have any (e.g. an API), send all the requests to Symfony with this `Caddyfile`.
The API then answered 9% more requests in worker mode, and 3% in classic mode:

```caddyfile
{
	frankenphp {
		worker {
			file ./public/index.php
		}
	}
}

:8000 {
	root ./public
	rewrite * /index.php
	php
}
```

Then start it with `frankenphp run`.

## Database

Install Doctrine DBAL, without [its bundle](04-compatibility.md#doctrinebundle):

```console
composer require doctrine/dbal
```

Then add the connection to `config/services.yaml`, for example with SQLite:

```yaml
services:
    Doctrine\DBAL\Connection:
        factory: ['Doctrine\DBAL\DriverManager', getConnection]
        arguments:
            -
                driver: pdo_sqlite
                path: '%kernel.project_dir%/var/data.db'
                driverOptions:
                    # In classic mode, keeps the connection open between requests
                    !php/const PDO::ATTR_PERSISTENT: true
```

To display data, select only what's needed in a single SQL query, and put it in a small class
(a "read model"):

```php
<?php

declare(strict_types=1);

namespace App\View;

final readonly class PostView
{
    public function __construct(
        public int $id,
        public string $title,
        public string $author,
    ) {
    }
}
```

For example in a repository:

```php
<?php

declare(strict_types=1);

namespace App\Repository;

use App\View\PostView;
use Doctrine\DBAL\Connection;

final readonly class PostRepository
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    /** @return list<PostView> */
    public function findLatest(int $limit): array
    {
        $rows = $this->connection->fetchAllAssociative(<<<'SQL'
            SELECT posts.id, posts.title, users.username
            FROM posts
            JOIN users ON users.id = posts.user_id
            ORDER BY posts.id DESC
            LIMIT ?
            SQL,
            [$limit],
        );

        return array_map(
            fn (array $row): PostView => new PostView($row['id'], $row['title'], $row['username']),
            $rows,
        );
    }
}
```

With the ORM, there's more to do on each request:

* with entities, Doctrine often sends more queries (e.g. one per post, to get its author) and creates more objects
* with DQL, it also has to get the SQL translation from its cache
* with `ServiceEntityRepository`, it loads the metadata of the entities in classic mode, even for SQL queries

In worker mode, prepared statements can also be kept for the next requests, with
[a DBAL middleware](https://gnugat.github.io/2026/11/06/blazingly-phpast-symfony-81.html#reused-prepared-statements).

> **Note**: persistent connections gained 38% with SQLite, which opens and locks files for each connection.
> They haven't been measured with other databases.

## Request body

With `#[MapRequestPayload]`, Symfony reads the body with the Serializer component, then checks it with the Validator one.
In the API measured above, [this took 71.5% of the time](https://gnugat.github.io/2026/11/06/blazingly-phpast-symfony-81.html#no-serializer-no-validator)
of the request that creates a post, which only has one field.

After reading this field by hand and removing both components, the API answered 4% more requests in classic mode, and 9% in worker mode,
even though only 1% of the requests create a post. Part of this gain comes from a listener that was only there for the Validator,
and that Symfony called on each request.

So for small requests, read and validate the body by hand:

```php
<?php

declare(strict_types=1);

namespace App\Payload;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class CreatePost
{
    public function __construct(
        public string $title,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $payload = json_decode($request->getContent(), true);
        $title = $payload['title'] ?? null;
        if (!is_string($title) || '' === trim($title)) {
            throw new BadRequestHttpException('The title is required');
        }

        return new self(trim($title));
    }
}
```

Then in the controller:

```php
$createPost = CreatePost::fromRequest($request);
```

> **Note**: with `MicroFrameworkBundle`, [controllers only have a `Request` argument](05-incompatibility.md#controller-method-arguments).
>
> For requests with many fields, both components can still be [installed](04-compatibility.md#symfony-components)
> and used from the controller.

## Security

With [SecurityBundle](04-compatibility.md#securitybundle), Symfony creates the services of the firewall for each request in classic mode,
even if the page is public. After skipping it for the public pages, the API measured above answered 5% more requests.

For example in an API where everybody can read posts, but only users can write them:

```yaml
security:
    firewalls:
        public:
            pattern: ^/posts
            methods: [GET]
            security: false
        main:
            lazy: true
            stateless: true
            # ...
```

> **Note**: `access_control` isn't checked for the requests of the `public` firewall,
> so only list there what everybody can see.

## JSON

With the Serializer component, Symfony looks up the metadata of each property of each object.
In the API measured above, [this took 53% of the time](https://gnugat.github.io/2026/11/06/blazingly-phpast-symfony-81.html#jsonstreamer)
of the request that lists the posts.

Read models don't need it: their properties are public, so PHP can write their JSON.
In the controller, with `App\Repository\PostRepository` injected in its constructor:

```php
return new JsonResponse($this->posts->findLatest(20));
```

> **Note**: in the graph, the Serializer is first replaced by the JsonStreamer component, then by the database.
> On a page that lists 20 posts, `JsonResponse` alone answered 11% more requests than JsonStreamer in classic mode,
> and 12% in worker mode. It was as fast as the database.

## Error handler

In classic mode, the Runtime component registers Symfony's error handler on each request, which takes about 16 µs.
Without it, a page that lists 20 posts answered 9% more requests, and a "Hello World" 12% more.

To disable it, start the production server with this environment variable:

```console
APP_RUNTIME_OPTIONS='{"error_handler": false}' frankenphp php-server --listen :8000 --root public
```

Exceptions still have their error page, but:

* fatal errors (e.g. no memory left) display a blank page
* PHP warnings and fatal errors are only written in the logs of PHP, not in the ones of the application

In worker mode, leave it on: it's only registered when Symfony starts, so there's nothing to gain.

> **Note**: it also hides PHP's errors from visitors. Before disabling it, make sure that PHP uses
> [`php.ini-production`](#php-settings), or they'd see the warnings with the paths of the files.
>
> The variable can't be set in `.env`, as the Runtime component reads its options before this file.
