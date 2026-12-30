# Installation

`MicroFrameworkBundle` can be installed in new and existing applications.

Here's how to create a new Symfony 7 project:

```console
composer create-project symfony/skeleton:"7.4.*" my_project_directory
cd my_project_directory
```

> **Note**: For an existing application, commit everything first. When removing
> `FrameworkBundle`, Symfony Flex also deletes the files that came with it
> (e.g. `src/Kernel.php`, `public/index.php` and `config/services.yaml`),
> even if they've been changed: get yours back with git.

## Dependencies

First, replace `FrameworkBundle` by `MicroFrameworkBundle`:

```console
composer remove --no-scripts symfony/framework-bundle
composer require --no-scripts gnugat/micro-framework-bundle
```

Symfony Flex updates `config/bundles.php`. If it's not installed, then replace:

* `Symfony\Bundle\FrameworkBundle\FrameworkBundle`
* with `Gnugat\MicroFrameworkBundle\GnugatMicroFrameworkBundle`

## Configuration

The `framework` configuration key isn't available anymore, so remove it from:

* the files in `config/packages/` (in a new project, delete `config/packages/routing.yaml`)
* `config/services.yaml`

Then set up autowiring and autoconfiguration in `config/services.yaml`:

```yaml
services:
    _defaults:
        autowire: true
        autoconfigure: true

    App\:
        resource: '../src/'
        exclude:
            - '../src/Kernel.php'

    # Controllers have to be marked as "public"
    App\Controller\:
        resource: '../src/Controller/'
        public: true
```

The routes are loaded from the `#[Route]` attribute of the controllers
(`config/routes.yaml` and `config/routes/` can be deleted).

To load other routes (e.g. the ones of a third party bundle), create files in the
`config/routings/` directory. Once it has any, only these files are used, so the routes
of the controllers need to be added there too, for example in `config/routings/attributes.yaml`:

```yaml
controllers:
    resource: routing.controllers
```

With Symfony 7.3 and lower, `routing.controllers` isn't supported, and the `config/routings/`
directory is required. Use the directory of the controllers instead:

```yaml
controllers:
    resource:
        path: ../../src/Controller/
        namespace: App\Controller
    type: attribute
```

> **Note**: Another directory can be used by setting the `router.resource` parameter.

## Kernel

`MicroKernelTrait` is provided by `FrameworkBundle`, so `src/Kernel.php` needs to
load the bundles and the configuration:

```php
<?php

namespace App;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    public function registerBundles(): iterable
    {
        $bundles = require $this->getProjectDir().'/config/bundles.php';
        foreach ($bundles as $class => $envs) {
            if ($envs[$this->environment] ?? $envs['all'] ?? false) {
                yield new $class();
            }
        }
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load($this->getProjectDir().'/config/packages/*.yaml', 'glob');
        $loader->load($this->getProjectDir().'/config/services.yaml');
    }
}
```

## Front controller

Create `public/index.php` if it was deleted:

```php
<?php

use App\Kernel;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
```

## Console

In the `bin/console` file, replace:

* `use Symfony\Bundle\FrameworkBundle\Console\Application;`
* with `use Gnugat\MicroFrameworkBundle\Service\KernelApplication as Application;`

The commands that `FrameworkBundle` provides aren't available, apart from
`cache:clear` and `cache:warmup`.

## Environment variables

The values that depend on the machine or on the environment (e.g. passwords) can be read from
environment variables, and from the `.env` files with
[Dotenv](https://symfony.com/doc/current/configuration.html#configuring-environment-variables-in-env-files).

Projects created with `symfony/skeleton` already have it: the Runtime component loads the `.env` files.
For example, with this variable in `.env`:

```
DATABASE_HOST=127.0.0.1
```

It can be used in `config/services.yaml`:

```yaml
parameters:
    database_host: '%env(DATABASE_HOST)%'
```

Or directly in a service, with `#[Autowire]`:

```php
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class MyService
{
    public function __construct(
        #[Autowire(env: 'DATABASE_HOST')]
        private string $databaseHost,
    ) {
    }
}
```

Its value is read when the service is created, so the cache doesn't need to be cleared when it changes.
[Processors](https://symfony.com/doc/current/configuration/env_var_processors.html)
(e.g. `%env(int:DATABASE_PORT)%`) can be used, and so can your own ones:
classes implementing `EnvVarProcessorInterface` are automatically registered.

In production, set `APP_ENV=prod` and the other values as real environment variables: they have
priority over the `.env` files. When deploying, compile these files so they aren't parsed on each request:

```console
composer dump-env prod
```

### Without Symfony Flex and Runtime

First, install Dotenv:

```console
composer require symfony/dotenv
```

Then load the `.env` file in the front controller, before creating the kernel:

```php
<?php

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Request;

require_once __DIR__.'/../vendor/autoload.php';

(new Dotenv())->bootEnv(__DIR__.'/../.env');

$kernel = new Kernel($_SERVER['APP_ENV'], (bool) $_SERVER['APP_DEBUG']);
$request = Request::createFromGlobals();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
```

And in `bin/console`, after applying the `--env` and `--no-debug` options:

```php
#!/usr/bin/env php
<?php

use App\Kernel;
use Gnugat\MicroFrameworkBundle\Service\KernelApplication as Application;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Dotenv\Dotenv;

require_once __DIR__.'/../vendor/autoload.php';

$input = new ArgvInput();
if (null !== $env = $input->getParameterOption(['--env', '-e'], null, true)) {
    $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = $env;
}
if ($input->hasParameterOption('--no-debug', true)) {
    $_SERVER['APP_DEBUG'] = $_ENV['APP_DEBUG'] = '0';
}
(new Dotenv())->bootEnv(__DIR__.'/../.env');

$kernel = new Kernel($_SERVER['APP_ENV'], (bool) $_SERVER['APP_DEBUG']);
$application = new Application($kernel);
$application->run($input);
```

### Commands

The commands from Dotenv aren't registered by `MicroFrameworkBundle`,
they can be added in `config/services.yaml`:

```yaml
services:
    # `bin/console debug:dotenv`: lists the `.env` files, and their variables
    Symfony\Component\Dotenv\Command\DebugCommand:
        arguments: ['%kernel.environment%', '%kernel.project_dir%']
        autoconfigure: true

    # `bin/console dotenv:dump prod`: same as `composer dump-env prod`, without Symfony Flex
    Symfony\Component\Dotenv\Command\DotenvDumpCommand:
        arguments: ['%kernel.project_dir%']
        autoconfigure: true
```

### URLs in commands

The URLs generated in commands start with `http://localhost`,
unless the `DEFAULT_URI` variable is set:

```
DEFAULT_URI=https://example.com
```

> **Note**: `symfony/skeleton` already has this variable in `.env`. To use something else,
> set the `router.request_context.base_url` parameter.

## First controller

Here's a controller to try it all, `src/Controller/HelloController.php`:

```php
<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HelloController
{
    #[Route('/hello', name: 'hello', methods: ['GET'])]
    public function hello(Request $request): Response
    {
        return new Response("Hello {$request->query->get('name', 'World')}");
    }
}
```

## Event listeners

Event listeners can be registered with `#[AsEventListener]`:

```php
<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

class MyListener
{
    #[AsEventListener]
    public function onKernelResponse(ResponseEvent $event): void
    {
        $event->getResponse()->headers->set('X-My-Header', 'my value');
    }
}
```

## Debugging

Make sure to try and debug your application after that:

1. clear then warm up the cache: `bin/console cache:clear`, then `bin/console cache:warmup`
   (or remove it with `rm -rf var/cache`, if the console doesn't work yet)
2. try to run the console: `bin/console`
3. try to browse pages: `php -S localhost:8000 -t public`, then open `http://localhost:8000/hello`
4. run your tests

If any step fails, then:

* check if there's any configuration to remove
* check if it's a [bundle issue](02-compatibility.md) and if so if we can remove it
