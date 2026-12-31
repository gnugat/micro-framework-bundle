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

On each request, the Runtime component registers Symfony's error handler. It can be disabled in `composer.json`,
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

The [error pages](20-incompatibility.md#error-pages) are still displayed for exceptions, but without the error handler:

* fatal errors (e.g. no memory left) display a blank page
* PHP warnings are written in the logs of PHP, instead of the ones of the application
* in development, PHP warnings don't display an error page anymore

## FrankenPHP

[Symfony Docker](https://github.com/dunglas/symfony-docker) has development and production images with
[FrankenPHP](https://frankenphp.dev).

To use FrankenPHP without it, in worker mode (the application stays in memory between requests):

```console
frankenphp php-server --root public --worker public/index.php
```

> **Note**: in worker mode, the services that keep data have to
> [be reset between requests](https://symfony.com/doc/current/service_container.html#resetting-services).
