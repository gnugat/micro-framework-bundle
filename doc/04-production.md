# Production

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

## Error handler

The Runtime component registers Symfony's error handler on each request, to log PHP warnings and to display
fatal errors. The [error pages](20-incompatibility.md#error-pages) don't need it, so it can be disabled in `composer.json`,
to handle about 10% more requests on a "Hello World":

```json
{
    "extra": {
        "runtime": {
            "error_handler": false
        }
    }
}
```

Run `composer dump-autoload` after changing it.

## FrankenPHP

[Symfony Docker](https://github.com/dunglas/symfony-docker) has development and production images with
[FrankenPHP](https://frankenphp.dev).

To use FrankenPHP without it, in worker mode (the application stays in memory between requests):

```console
frankenphp php-server --root public --worker public/index.php
```

> **Note**: in worker mode, the services that keep data have to
> [be reset between requests](https://symfony.com/doc/current/service_container.html#resetting-services).
