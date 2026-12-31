# Performance

Here are some bits and bobs on how to soup up your Symfony app.

They come from [a micro blogging API, made for a public performance challenge](https://gnugat.github.io/2026/11/06/blazingly-phpast-symfony-81.html),
where each step was measured on top of the previous ones:

![Requests per second after each step: from 114 to 648 in worker mode, and from 38 to 178 in classic mode](02-performance-steps.png)

<details markdown="1">
<summary>Gains of each step</summary>

| Step                                                      | Classic mode | Worker mode |
|-----------------------------------------------------------|-------------:|------------:|
| [OPcache settings](#php-settings)                         |          +3% |         +2% |
| [Preloading](#php-settings)                               |         +21% |         +3% |
| [JIT](#php-settings)                                      |          +7% |        +30% |
| [Read models instead of entities](#database)              |         +25% |        +58% |
| [JsonStreamer instead of Serializer](#json)               |         +18% |        +40% |
| [Reading with SQL instead of DQL](#database)              |         +15% |        +23% |
| [Persistent connections](#database)                       |         +41% |         +2% |
| [Writing with SQL, and removing the ORM](#database)       |         +30% |        +12% |
| [No Serializer and Validator for requests](#request-body) |          +3% |         +6% |
| [Reusing prepared statements](#database)                  |          -5% |        +11% |
| [Writing JSON with the database](#json)                   |          +5% |         +4% |
| [Sending all requests to Symfony](#worker-mode)           |          +3% |         +6% |
| [Using the firewall only where needed](#security)         |          +7% |         +3% |

</details>

In classic mode, Symfony starts for each request (as with PHP-FPM).
In [worker mode](#worker-mode), it stays in memory between requests.

> **Note**: the same measure can vary by up to 5%.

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

With [FrankenPHP](https://frankenphp.dev), the application can be started in classic mode:

```console
frankenphp php-server --listen :8000 --root public
```

Or in worker mode, to stay in memory between requests:

```console
frankenphp php-server --listen :8000 --root public --worker public/index.php
```

Before any other optimisation, the API answers 3 times more requests in worker mode (114 per second instead of 38).

[Symfony Docker](https://github.com/dunglas/symfony-docker) has development and production images with FrankenPHP.

> **Note**: in worker mode, the services that keep data have to
> [be reset between requests](https://symfony.com/doc/current/service_container.html#resetting-services).

For each request, FrankenPHP first looks for a static file in `public/`.
If the application doesn't have any (e.g. an API), send all the requests to Symfony with this `Caddyfile`:

```caddyfile
{
	frankenphp {
		worker {
			file ./public/index.php
		}
	}
}

http://localhost:8000 {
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
(a "read model", here [`PostView`](#json)):

```php
<?php

declare(strict_types=1);

namespace App\Repository;

use App\View\PostView;
use Doctrine\DBAL\Connection;

class PostRepository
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

> **Note**: persistent connections gained 41% with SQLite, which opens and locks files for each connection.
> They haven't been measured with other databases.

## Request body

With `#[MapRequestPayload]`, Symfony reads the body with the Serializer component, then checks it with the Validator one.
In the API measured above, [this took 71.5% of the time](https://gnugat.github.io/2026/11/06/blazingly-phpast-symfony-81.html#no-serializer-no-validator)
of the request that creates a post, which only has one field.

After reading this field by hand and removing both components, the API answered 3% more requests in classic mode, and 6% in worker mode,
even though only 1% of the requests create a post. Part of this gain comes from a listener that was only there for the Validator,
and that Symfony called on each request.

So for small requests, read and validate the body by hand:

```php
<?php

declare(strict_types=1);

namespace App\Payload;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class CreatePost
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
even if the page is public. In the API measured above,
[skipping it saved about 100 µs](https://gnugat.github.io/2026/11/06/blazingly-phpast-symfony-81.html#experiments)
on requests that took 1.5 ms.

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
        public string $author,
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

To go further, the database can write the JSON, without creating any read model. For example with SQLite:

```sql
SELECT json_group_array(json_object('id', id, 'title', title) ORDER BY id DESC)
FROM posts
```

And with PostgreSQL:

```sql
SELECT COALESCE(json_agg(json_build_object('id', id, 'title', title) ORDER BY id DESC), '[]')
FROM posts
```

Then in the controller, pass the result to `JsonResponse::fromJsonString()`.

## Error handler

In classic mode, the Runtime component registers Symfony's error handler on each request.
It can be disabled, to save about 15 µs per request (10% of a "Hello World"):

```console
composer config --json extra.runtime.error_handler false
composer dump-autoload
```

Without it:

* fatal errors (e.g. no memory left) display a blank page
* PHP warnings are written in the logs of PHP, instead of the ones of the application
* in development, PHP warnings don't display an error page anymore

In worker mode, leave it on: it's only registered when Symfony starts, so there's nothing to gain.
