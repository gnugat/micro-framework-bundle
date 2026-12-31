# Installation

`MicroFrameworkBundle` can be installed in new and existing applications.

Here's how to create a new Symfony 8 project, with the [Symfony CLI](https://symfony.com/download):

```console
symfony new my_project_directory --version="8.2.*"
cd my_project_directory
```

<details markdown="1">
<summary>Without the Symfony CLI</summary>

Use Composer, then commit the files (`symfony new` already does it):

```console
composer create-project symfony/skeleton:"8.2.*" my_project_directory
cd my_project_directory
git init
git add .
git commit -m "Created project"
```

</details>

## Dependencies

> **Note**: For an existing application, commit everything first.

Replace `FrameworkBundle` by `MicroFrameworkBundle`:

```console
composer remove --no-scripts symfony/framework-bundle
composer require --no-scripts gnugat/micro-framework-bundle
```

When removing `FrameworkBundle`, Symfony Flex also deletes the files that came with it, even if they've been changed.
Get back the ones that are still needed:

```console
git checkout .gitignore config/preload.php config/services.yaml public/index.php src/Kernel.php
```

Symfony Flex, which is in `symfony/skeleton`, updates `config/bundles.php`.
If your application doesn't have it, then replace:

* `Symfony\Bundle\FrameworkBundle\FrameworkBundle`
* with `Gnugat\MicroFrameworkBundle\GnugatMicroFrameworkBundle`

## Configuration

The `framework` configuration key isn't available anymore. If your application uses it, remove it from
`config/services.yaml` and from the files in `config/packages/`:
[here's what can be configured](20-incompatibility.md#framework-configuration).

Also delete `config/packages/routing.yaml`, if it only has `default_uri`: with this file, the `DEFAULT_URI`
environment variable is read on each request. `MicroFrameworkBundle` only reads it in commands.

When debugging, Symfony writes two files to help with the autocompletion of the configuration:
`config/reference.php` (for PHP files) and `config/schema.json` (for YAML and JSON files).

## Routes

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

## Console

In the `bin/console` file, replace:

* `use Symfony\Bundle\FrameworkBundle\Console\Application;`
* with `use Gnugat\MicroFrameworkBundle\Service\KernelApplication as Application;`

The commands that `FrameworkBundle` provides aren't available, apart from
`cache:clear`, `cache:warmup` and `debug:dotenv`.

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

## Try it

1. clear then warm up the cache: `bin/console cache:clear`, then `bin/console cache:warmup`
   (or remove it with `rm -rf var/cache`, if the console doesn't work yet)
2. list the commands: `bin/console`
3. start the web server of the Symfony CLI: `symfony server:start`, then open `http://localhost:8000/hello`
   (or use the one of PHP: `php -S localhost:8000 -t public`)
4. run your tests

If any step fails, then check:

* if there's any `framework` configuration left
* if one of your bundles needs `FrameworkBundle` (see [Compatibility](02-compatibility.md))

## Environment variables

Projects created with `symfony/skeleton` can use environment variables and `.env` files, as described in
[Symfony's documentation](https://symfony.com/doc/current/configuration.html#configuration-based-on-environment-variables).

When deploying, compile the `.env` files so they aren't parsed on each request:

```console
composer dump-env prod
```

The URLs generated in commands start with the `DEFAULT_URI` variable,
which is `http://localhost` in the `.env` file of `symfony/skeleton`:

```
DEFAULT_URI=https://example.com
```

## Without Symfony Flex and Runtime

In older applications, install Dotenv to use `.env` files:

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

To compile the `.env` files, add this command in `config/services.yaml`, then run `bin/console dotenv:dump prod`:

```yaml
services:
    Symfony\Component\Dotenv\Command\DotenvDumpCommand:
        arguments: ['%kernel.project_dir%']
        autoconfigure: true
```
