# Incompatibility

Some features of Symfony's `FrameworkBundle` aren't in `MicroFrameworkBundle`, for example `AbstractController`
and its shortcut methods.

Others are available, but without the `framework` configuration key: the [router](#framework-configuration),
the [error pages](#error-pages), the [trusted proxies and hosts](#trusted-proxies-and-hosts) and the [locale](#locale).

## Bundles

These bundles can't be used with `MicroFrameworkBundle`:

* `symfony/web-profiler-bundle`: it needs the profiler, which is only configured by `FrameworkBundle`
* `easycorp/easyadmin-bundle`: it needs the services of `symfony/form`, which doesn't have its own bundle
* `lexik/jwt-authentication-bundle`: its commands extend a class from `FrameworkBundle`.
  SecurityBundle can check JWTs too, with [`access_token`](https://symfony.com/doc/current/security/access_token.html),
  but the login endpoint which creates them has to be written by hand
* `scheb/2fa-bundle`: it stores the state of the login in the session, and only
  [stateless firewalls](04-compatibility.md#securitybundle) are supported

Have a look at [Compatibility](04-compatibility.md) for the ones that can be used.

## Controller method arguments

Controllers should only have a `Request` argument. Their services go in the constructor:

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\MyService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final readonly class MyController
{
    public function __construct(
        private MyService $myService,
    ) {
    }

    #[Route('/my-path/{id}', name: 'my_path', methods: ['GET'])]
    public function myAction(Request $request): Response
    {
        $result = $this->myService->doesSomething(
            $request->attributes->get('id'), // route parameter
            $request->query->get('query_argument', 'default'),
        );

        return new JsonResponse($result);
    }
}
```

With `FrameworkBundle`, services can also be method arguments.

`#[MapRequestPayload]`, `#[MapQueryString]` and the other `#[Map…]` attributes aren't available either, and won't be:
[they slow down applications](02-performance.md#request-body).

## Controller attributes

These attributes aren't available, here's what to do instead:

* `#[AsController]`: nothing if the controller has a `#[Route]` attribute. If its route is in `config/routes.yaml`,
  set `public: true` on the controller in `config/services.yaml` (as for the [error controller](#error-pages))
* `#[Cache]`: set the cache headers on the response, e.g. `$response->setPublic()->setMaxAge(60)`
* `#[IsSignatureValid]`: call `verify($request)` on `Symfony\Component\HttpFoundation\UriSigner`
  (it has to be registered as a service, with a secret)
* `#[Lock]`: use `LockFactory`, from [LockBundle](04-compatibility.md#symfony-components)
* `#[RateLimit]`: use a rate limiter, from [RateLimiterBundle](04-compatibility.md#symfony-components)
* `#[Serialize]`: return a `JsonResponse`

> **Note**: `#[AsController]` is ignored, but the container can't be compiled when a controller uses one of the others.
> Otherwise a controller could lose its protection (e.g. `#[RateLimit]`) without anyone noticing.

## Sessions

There's no session: `$request->getSession()` throws an exception.
That's why only [stateless firewalls](04-compatibility.md#securitybundle) are supported.

## Console commands

`FrameworkBundle` is the one defining most of the familiar commands (`about`, `assets:install`, `debug:autowiring`,
`debug:config`, `debug:container`, `debug:router`, `lint:container`, `lint:yaml`, `router:match`, `secrets:set`, etc).

`MicroFrameworkBundle` only reimplements the bare minimum (`cache:clear` and `cache:warmup`).
There's also `debug:dotenv`, which comes from Symfony's `ConsoleBundle`.

## Tests

`KernelTestCase` and `WebTestCase` aren't available, here's [what to use instead](06-tests.md).

## Framework configuration

There's no `framework` configuration key. Since Symfony 8.2, many of its options are only aliases for the ones of
[the components' bundles](04-compatibility.md#symfony-components): `framework.cache` is `cache`, `framework.lock` is `lock`, etc.

For `framework.router` it's `router`, from Symfony's `RouterBundle`, which `MicroFrameworkBundle` uses.
It has the same options, and these ones don't need to be set:

* `resource`: by default it's `config/routes.yaml` and the files in `config/routes/`, as with Symfony's `MicroKernelTrait`
* `default_uri`: by default it's the `DEFAULT_URI` environment variable, as in `config/packages/routing.yaml`
  (created by Symfony Flex). But it's only read by commands, instead of on each request

The following `framework` options are replaced by parameters, in `config/services.yaml`:

| `FrameworkBundle`                 | `MicroFrameworkBundle`                                                                      |
|-----------------------------------|---------------------------------------------------------------------------------------------|
| `framework.default_locale`        | `kernel.default_locale` (see [Locale](#locale))                                             |
| `framework.enabled_locales`       | `kernel.enabled_locales`                                                                    |
| `framework.error_controller`      | `http_kernel.error_controller` (see [Error pages](#error-pages))                            |
| `framework.handle_all_throwables` | `http_kernel.handle_all_throwables`                                                         |
| `framework.secret`                | `kernel.secret` ([some bundles](04-compatibility.md#services-from-frameworkbundle) need it) |
| `framework.trusted_*`             | `kernel.trusted_*` (see [Trusted proxies and hosts](#trusted-proxies-and-hosts))            |

## Error pages

When an exception is thrown, a page is displayed with its status code:

* the one of the exception for the ones from HttpKernel (e.g. 404 for `NotFoundHttpException`)
* the one of the `#[WithHttpStatus]` attribute, if the exception has it
* 500 otherwise

The page only has details about the exception when debugging.

The exceptions are also logged, as well as the errors from commands: with the `logger` service
(e.g. the one from `symfony/monolog-bundle`), or in the error log of PHP if there isn't any.

To have your own page (or JSON), create a controller. The exception is in the attributes of the request:

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final readonly class ErrorController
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

## Trusted proxies and hosts

Behind a load balancer or a reverse proxy, set which ones can be trusted in `config/services.yaml`.
Otherwise the IP address of the client is the one of the proxy, and URLs are generated with `http://`:

```yaml
parameters:
    kernel.trusted_proxies: '10.0.0.0/8'
    kernel.trusted_headers: ['x-forwarded-for', 'x-forwarded-proto']
```

The requests for unknown hosts can be rejected, with regular expressions:

```yaml
parameters:
    kernel.trusted_hosts: ['^example\.com$']
```

`FrameworkBundle` reads the `SYMFONY_TRUSTED_PROXIES` and `SYMFONY_TRUSTED_HOSTS` environment variables,
`MicroFrameworkBundle` doesn't. To use them, set the parameters from these variables
(several values are separated by commas):

```yaml
parameters:
    kernel.trusted_proxies: '%env(default::SYMFONY_TRUSTED_PROXIES)%'
    kernel.trusted_headers: ['x-forwarded-for', 'x-forwarded-proto']
    kernel.trusted_hosts: '%env(default::SYMFONY_TRUSTED_HOSTS)%'
```

With `default::`, nothing is trusted or rejected when the variables aren't set.

## Locale

Symfony's `LocaleListener` sets the locale of the request from the `_locale` parameter of the route,
and uses it to generate URLs. It isn't enabled by default, as many applications only have one language:

```yaml
services:
    Symfony\Component\HttpKernel\EventListener\LocaleListener:
        arguments: ['@request_stack', '%kernel.default_locale%', '@router']
        tags: [kernel.event_subscriber]
```

The routes that don't have a `_locale` parameter use `kernel.default_locale`, which is `en` by default.
