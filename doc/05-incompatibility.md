# Incompatibility

Symfony's official FrameworkBundle offers a couple of features that we have chosen not to implement in this MicroFrameworkBundle,
at least not out of the box.

## Controller method arguments

With the Micro Framework Bundle, your controller actions should only have a `Request` argument:

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\MyService;

class MyController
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

        return new Response(json_encode($result), 200, [
            'Content-Type' => 'application/json',
        ]);
    }
}
```

This is in contrast with Symfony's official Framework Bundle,
which allows you to either inject services, or route parameters.

`#[MapRequestPayload]`, `#[MapQueryString]` and the other `#[Map…]` attributes aren't available either, and won't be:
the Serializer and Validator components they rely on slow down applications.
For example they took 71.5% of the time of a request with a single field in
[this API](https://gnugat.github.io/2026/11/06/blazingly-phpast-symfony-81.html).
Here's how to [read the request body by hand](02-performance.md#request-body).

> **Note**: Symfony's official Framework Bundle also provides an `AbstractController`,
> which provides shortcut methods. There are no such class in the Micro Framework Bundle.

## Controller attributes

These attributes are read by listeners that `MicroFrameworkBundle` doesn't have:
`#[Cache]`, `#[IsSignatureValid]`, `#[Lock]`, `#[RateLimit]` and `#[Serialize]`.

As some of them protect the controller, the container can't be compiled when a service uses one of them.
The exception is when the application registers `Symfony\Component\HttpKernel\EventListener\ControllerAttributesListener`:
it's then in charge of the listeners for these attributes.

`#[IsGranted]` and `#[IsCsrfTokenValid]` need [SecurityBundle](04-compatibility.md#securitybundle),
the container can't be compiled without it either.

## Private controllers

Controllers are retrieved from the container, so they have to be public services.
The ones that have a `#[Route]` attribute are automatically made public, when `autoconfigure` is enabled.

The ones that only have their routes in configuration files have to be marked as public:

```yaml
services:
    App\Controller\MyController:
        public: true
```

In Symfony's official Framework Bundle, `#[AsController]` can be used for these.

## Framework configuration

There's no `framework` configuration key.

The router has its own key, which has the same options as `framework.router`. All of them are optional:

```yaml
# config/packages/router.yaml
router:
    # Where the routes are: `config/routes.yaml` and `config/routes/` by default
    resource: '%kernel.project_dir%/config/routings/'
    # Needed when `resource` is a directory
    type: directory
    # Start of the URLs generated in commands: the `DEFAULT_URI` environment variable by default
    default_uri: 'https://example.com'
    # Whether a URL can be generated with a parameter that doesn't match the requirements of the route:
    # `true` for an exception, `null` to generate it. It's `true` when debugging, `null` otherwise
    strict_requirements: true
    # Whether requirements match UTF-8 characters: `true` by default.
    # It can also be set on a route, with `options: ['utf8' => false]`
    utf8: true
```

> **Note**: Avoid environment variables in `default_uri`, as they'd be read on each request.
> `DEFAULT_URI` is only read by commands.

The bundle also has a few parameters, which can be set in `config/services.yaml`:

* `http_kernel.error_controller`: the controller which creates the [error pages](#error-pages),
  `~` to not have any
* `http_kernel.handle_all_throwables`: whether PHP errors (e.g. `TypeError`) go through
  the `kernel.exception` event like exceptions do, `true` by default
* `kernel.default_locale`: the locale of the URLs generated for localized routes, `en` by default
* `kernel.enabled_locales`: the only locales that `_locale` can have in routes, any of them by default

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
        arguments: ['@request_stack', 'en', '@router']
        tags: [kernel.event_subscriber]
```

Here `en` is the locale of the routes that don't have a `_locale` parameter.

## Bundles

These bundles can't be used with `MicroFrameworkBundle`:

* `symfony/web-profiler-bundle`: it needs the profiler, which is only configured by `FrameworkBundle`
* `easycorp/easyadmin-bundle`: it needs the services of `symfony/form`, which doesn't have its own bundle
* `lexik/jwt-authentication-bundle`: its commands extend a class from `FrameworkBundle`.
  Firewalls can use [`access_token`](04-compatibility.md#securitybundle) instead
* `scheb/2fa-bundle`: it stores the state of the login in the session, and only
  [stateless firewalls](04-compatibility.md#securitybundle) are supported

Have a look at [Compatibility](04-compatibility.md) for the ones that can be used.

## Console commands

The only commands provided are `cache:clear`, `cache:warmup` and `debug:dotenv`: there's no
`debug:container`, `debug:router`, `lint:container`, etc.

Commands can have `SymfonyStyle` as a method argument, it replaces the input and the output:

```php
<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\MyService;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:do-something', 'Does something')]
class DoSomethingCommand
{
    public function __construct(
        private MyService $myService,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument] string $id): int
    {
        $io->success($this->myService->doesSomething($id));

        return Command::SUCCESS;
    }
}
```

Services can also be method arguments, but as for controllers we recommend to use the constructor.
