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

With these commands, [Symfony Flex](https://symfony.com/doc/current/setup/flex.html) updates `config/bundles.php`,
and deletes the files that came with `FrameworkBundle`, even if they've been changed.
Get back the ones that are still needed:

```console
git checkout .gitignore config/preload.php config/services.yaml public/index.php src/Kernel.php
```

> **Note**: Older applications might not have Symfony Flex, here's [what to do without it](#without-symfony-flex).

## Configuration

Delete `config/packages/routing.yaml` (or only remove `default_uri` from it, if you've added other options).
It's an optimisation: with `default_uri`, the `DEFAULT_URI` environment variable is read on each request,
but `MicroFrameworkBundle` only needs it in commands.

The `framework` configuration key isn't available anymore. If your application uses it, remove it from
`config/services.yaml` and from the files in `config/packages/`:
[here's what can be configured](20-incompatibility.md#framework-configuration).

> **Note**: Oh noes, two new config files have appeared: `config/reference.php` and `config/schema.json`!
> Don't panic, they're created by Symfony in debug mode, and are used by editors to autocomplete the configuration.

## Routes

The routes are loaded from the `#[Route]` attribute of the controllers, which are automatically public.

Delete `config/routes.yaml`, as `MicroFrameworkBundle` doesn't read it.

For an existing application, `config/routes.yaml` and `config/routes/` might have other routes
(e.g. the ones of a third party bundle): move these files to `config/routings/`.
Once this directory has any file, the routes are only loaded from there, so make sure that
one of them also loads the controllers:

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

## Without Symfony Flex

In `config/bundles.php`, replace:

* `Symfony\Bundle\FrameworkBundle\FrameworkBundle`
* with `Gnugat\MicroFrameworkBundle\GnugatMicroFrameworkBundle`

To use `.env` files, install the Dotenv component, and the Runtime one which loads them:

```console
composer require symfony/dotenv symfony/runtime
```

Then create `.env`, and copy these files from the Symfony Empty Edition, which doesn't use Symfony Flex either:

* [`public/index.php`](https://github.com/gnugat/symfony-empty-edition/blob/main/public/index.php)
* [`bin/console`](https://github.com/gnugat/symfony-empty-edition/blob/main/bin/console)
  (with the [change for `MicroFrameworkBundle`](#console))

In both, replace `App\AppKernel` with the class of your kernel.

To compile the `.env` files, add this command in `config/services.yaml`, then run `bin/console dotenv:dump prod`:

```yaml
services:
    Symfony\Component\Dotenv\Command\DotenvDumpCommand:
        arguments: ['%kernel.project_dir%']
        autoconfigure: true
```
