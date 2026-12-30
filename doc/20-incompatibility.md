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

There's no `framework` configuration key: the bundle only has a few parameters,
which can be set in `config/services.yaml`:

* `http_kernel.error_controller`: the controller which creates the [error pages](03-http.md),
  `~` to not have any
* `http_kernel.handle_all_throwables`: whether PHP errors (e.g. `TypeError`) go through
  the `kernel.exception` event like exceptions do, `true` by default
* `router.request_context.base_url`: the start of the URLs generated in commands,
  the `DEFAULT_URI` environment variable by default
* `router.resource`: where the routes are, `%kernel.project_dir%/config/routings` by default
* `router.resource_type`: how to load them, `directory` by default

## Console commands

The only commands provided are `cache:clear` and `cache:warmup`: there's no
`debug:container`, `debug:router`, `lint:container`, etc.
