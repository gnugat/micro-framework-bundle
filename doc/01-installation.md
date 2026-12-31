# Installation

`MicroFrameworkBundle` can be installed in new and existing applications.

Here's how to create a new Symfony 8 project:

```console
composer create-project symfony/skeleton:"^8.2" my_project_directory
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

Symfony Flex, which is in `symfony/skeleton`, updates `config/bundles.php`.
If your application doesn't have it, then replace:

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
```

The routes are loaded from the `#[Route]` attribute of the controllers, which are automatically public
(`config/routes.yaml` and `config/routes/` can be deleted).

To load other routes (e.g. the ones of a third party bundle), create files in the
`config/routings/` directory. Once it has any, only these files are used, so the routes
of the controllers need to be added there too, for example in `config/routings/attributes.yaml`:

```yaml
controllers:
    resource: routing.controllers
```

> **Note**: To load the routes from somewhere else, set `resource` in the
> [`router` configuration](20-incompatibility.md#framework-configuration).

When debugging, Symfony writes two files to help with the autocompletion of the configuration:
`config/reference.php` (for PHP files) and `config/schema.json` (for YAML and JSON files).
They can be added to `.gitignore`.

## Kernel

`MicroKernelTrait` is provided by `FrameworkBundle`. `src/Kernel.php` doesn't need it, as Symfony's `Kernel`
loads `config/bundles.php`, `config/packages/` and `config/services.yaml`:

```php
<?php

namespace App;

use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    public function getProjectDir(): string
    {
        return \dirname(__DIR__);
    }
}
```

> **Note**: `getProjectDir()` is optional: without it, Symfony looks for `composer.json` on each request.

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

`bin/console debug:dotenv` lists the `.env` files, and their variables.

The other command from Dotenv can be added in `config/services.yaml`:

```yaml
services:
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
> set `default_uri` in the [`router` configuration](20-incompatibility.md#framework-configuration).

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
