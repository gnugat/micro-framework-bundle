# HTTP

What `MicroFrameworkBundle` does with requests and responses, apart from calling controllers.

## Error pages

When an exception is thrown, a page is displayed with its status code:

* the one of the exception for the ones from HttpKernel (e.g. 404 for `NotFoundHttpException`)
* 500 otherwise

The page only has details about the exception when debugging.

This is only for exceptions: with Symfony 4, PHP errors (e.g. `TypeError`) don't go through the `kernel.exception` event.
They're displayed and logged by Symfony's error handler, which the Runtime component registers.

The exceptions are also logged, as well as the errors from commands: with the `logger` service
(e.g. the one from `symfony/monolog-bundle`), or in the error log of PHP if there isn't any.

To have your own page (or JSON), create a controller. The exception is in the attributes of the request:

```php
<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ErrorController
{
    public function __invoke(Request $request): Response
    {
        $exception = $request->attributes->get('exception');
        $statusCode = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;

        return new JsonResponse(['error' => Response::$statusTexts[$statusCode]], $statusCode);
    }
}
```

Then set it in `config/services.yaml`. As it doesn't have a route, it needs to be public:

```yaml
parameters:
    http_kernel.error_controller: App\Controller\ErrorController

services:
    App\Controller\ErrorController:
        public: true
```

An event listener can also set the response of the exception, the error controller isn't called then.

> **Note**: If your listeners set a response but let the event propagate to the next ones, then the error controller
> replaces it. Set `http_kernel.error_controller` to `~` to not have error pages, nor exceptions logged by the bundle.

## Redirects

`GET` and `HEAD` requests are redirected when their URL almost matches a route:

* `/articles/` to `/articles`, and `/articles` to `/articles/` (only the one with a route responds)
* `http://` to `https://`, for the routes with `schemes: ['https']`

## Trusted proxies and hosts

Behind a load balancer or a reverse proxy, set which ones can be trusted in `public/index.php`.
Otherwise the IP address of the client is the one of the proxy, and URLs are generated with `http://`:

```php
<?php

use App\Kernel;
use Symfony\Component\HttpFoundation\Request;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    Request::setTrustedProxies(['10.0.0.0/8'], Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
```

The second argument has the headers to trust.

The requests for unknown hosts can be rejected, with regular expressions:

```php
    Request::setTrustedHosts(['^example\.com$']);
```

To use environment variables, get them from `$context`:

```php
    if ('' !== $trustedProxies = $context['TRUSTED_PROXIES'] ?? '') {
        Request::setTrustedProxies(explode(',', $trustedProxies), Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
    }
```

> **Note**: From Symfony 5.2, it can be done with parameters in `config/services.yaml`.

## Locale

Symfony's `LocaleListener` sets the locale of the request from the `_locale` parameter of the route,
and uses it to generate URLs. It isn't enabled by default, as many applications only have one language:

```yaml
services:
    Symfony\Component\HttpKernel\EventListener\LocaleListener:
        arguments: ['@request_stack', 'en', '@router']
        tags: [kernel.event_subscriber]
```

Here `en` is the locale of the routes that don't have a `_locale` parameter.
