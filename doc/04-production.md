# Production

## Deployment

Install the dependencies without the development ones, compile the `.env` files so they aren't parsed
on each request, and create the cache:

```console
export APP_ENV=prod
composer install --no-dev --optimize-autoloader
composer dump-env prod
bin/console cache:clear
```

Symfony Flex removes `cache:clear` from `composer.json` along with `FrameworkBundle`.
To have it executed by `composer install` again, put it back:

```json
{
    "scripts": {
        "auto-scripts": {
            "cache:clear": "symfony-cmd"
        }
    }
}
```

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
[FrankenPHP](https://frankenphp.dev). For the production one, put `cache:clear` back in `composer.json`
(see [Deployment](#deployment)), so that it has classes to preload.

To use FrankenPHP without it, in worker mode (the application stays in memory between requests):

```console
frankenphp php-server --root public --worker public/index.php
```

> **Note**: in worker mode, the services that keep data have to
> [be reset between requests](https://symfony.com/doc/current/service_container.html#resetting-services).
