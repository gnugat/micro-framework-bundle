# Incompatibility

Symfony's official FrameworkBundle offers a couple of features that we have chosen not to implement in this MicroFrameworkBundle,
at least not out of the box.

## Controller method arguments

With the Micro Framework Bundle, your controller actions should only have a `Request` argument:

```php
<?php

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

> **Note**: Symfony's official Framework Bundle also provides an `AbstractController`,
> which provides shortcut methods. There are no such class in the Micro Framework Bundle.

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

There's no `framework` configuration key: the bundle only has a few parameters,
which can be set in `config/services.yaml`:

* `http_kernel.error_controller`: the controller which creates the [error pages](#error-pages),
  `~` to not have any
* `http_kernel.handle_all_throwables`: whether PHP errors (e.g. `TypeError`) go through
  the `kernel.exception` event like exceptions do, `true` by default
* `router.resource`: where the routes are, `%kernel.project_dir%/config/routings` by default
* `router.resource_type`: how to load them, `directory` by default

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

## Console commands

The only commands provided are `cache:clear` and `cache:warmup`: there's no
`debug:container`, `debug:router`, `lint:container`, etc.

Commands can have `SymfonyStyle` as a method argument, it replaces the input and the output:

```php
<?php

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
