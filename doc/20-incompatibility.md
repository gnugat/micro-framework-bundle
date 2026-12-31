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

## Controller attributes

These attributes are read by listeners that `MicroFrameworkBundle` doesn't have:
`#[Cache]`, `#[IsSignatureValid]`, `#[Lock]`, `#[RateLimit]` and `#[Serialize]`.

As some of them protect the controller, the container can't be compiled when a service uses one of them.
The exception is when the application registers `Symfony\Component\HttpKernel\EventListener\ControllerAttributesListener`:
it's then in charge of the listeners for these attributes.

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
    # Where the routes are: the `config/routings` directory if it has any files,
    # the controllers with a `#[Route]` attribute otherwise
    resource: '%kernel.project_dir%/config/routes.yaml'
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

* `http_kernel.error_controller`: the controller which creates the [error pages](03-http.md),
  `~` to not have any
* `http_kernel.handle_all_throwables`: whether PHP errors (e.g. `TypeError`) go through
  the `kernel.exception` event like exceptions do, `true` by default
* `kernel.default_locale`: the locale of the URLs generated for localized routes, `en` by default
* `kernel.enabled_locales`: the only locales that `_locale` can have in routes, any of them by default

## Console commands

The only commands provided are `cache:clear`, `cache:warmup` and `debug:dotenv`: there's no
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
