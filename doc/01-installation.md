# Installation

Create a new application with the [Symfony CLI](https://symfony.com/download)
(skip this step for an existing one):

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

For both existing and new apps, the next steps are the same,
first replace `FrameworkBundle` by `MicroFrameworkBundle`:

```console
composer remove --no-scripts symfony/framework-bundle

composer require --no-scripts gnugat/micro-framework-bundle
```

With these commands, [Symfony Flex](https://symfony.com/doc/current/setup/flex.html) updates `config/bundles.php`.

But it also deletes the files that came with `FrameworkBundle`, even if they've been changed!
And it removes `cache:clear` from the scripts that `composer install` executes.

Get back what's still needed and delete `config/packages/routing.yaml`,
so that the `DEFAULT_URI` environment variable isn't read on each request:

```console
git checkout .gitignore config/preload.php config/services.yaml public/index.php src/Kernel.php

composer config scripts.auto-scripts.cache:clear symfony-cmd

rm config/packages/routing.yaml
```

<details markdown="1">
<summary>For existing applications</summary>

* The `framework` configuration key isn't available anymore: remove it from `config/services.yaml`
  and from the files in `config/packages/` ([here's what can be configured](05-incompatibility.md#framework-configuration))
* If `config/packages/routing.yaml` has other options, only remove `default_uri` from it
* Older applications might not have the Runtime component: [add it](#without-the-runtime-component)
* They might not have Symfony Flex either, here's [what to do without it](#without-symfony-flex)

</details>

> **Note**: Oh noes, two new config files have appeared: `config/reference.php` and `config/schema.json`!
>
> Don't panic, they're created by Symfony in debug mode, and are used by editors to autocomplete the configuration.

Next, edit `src/Kernel.php` by removing `MicroKernelTrait` and `getAllowedEnvs()`,
which only work with `FrameworkBundle`:

```php
<?php

declare(strict_types=1);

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

> **Note**: `getProjectDir()` is optional, it's an optimisation:
> without it, Symfony looks for `composer.json` on each request.

Finally, edit `bin/console` by replacing:

* `use Symfony\Bundle\FrameworkBundle\Console\Application;`
* with `use Gnugat\MicroFrameworkBundle\Service\KernelApplication as Application;`

Out of the commands that `FrameworkBundle` provides, only these ones are available:

* `cache:clear`
* `cache:warmup`
* `debug:dotenv`

## Try it

Create a first controller, `src/Controller/HelloController.php`:

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final readonly class HelloController
{
    #[Route('/hello', name: 'hello', methods: ['GET'])]
    public function hello(Request $request): Response
    {
        return new Response("Hello {$request->query->get('name', 'World')}");
    }
}
```

Then:

1. clear and warm up the cache: `bin/console cache:clear`
   (or remove it with `rm -rf var/cache`, if the console doesn't work yet)
2. list the commands: `bin/console`
3. [install FrankenPHP](https://frankenphp.dev/docs/#getting-started) and start it with
   `frankenphp php-server --listen :8000 --root public`, then open `http://localhost:8000/hello`
4. run your [tests](06-tests.md)

If any step fails, then check:

* if there's any `framework` configuration left
* if one of your bundles needs `FrameworkBundle` (see [Compatibility](04-compatibility.md))

## Classic and worker modes

The command above starts FrankenPHP in classic mode: Symfony starts for each request, as with PHP-FPM.

In worker mode, Symfony stays in memory between requests, which is [faster](02-performance.md#worker-mode).
With `--watch`, it starts again when a file changes:

```console
frankenphp php-server --listen :8000 --root public --worker public/index.php --watch
```

## Without the Runtime component

Symfony's skeleton comes with the Runtime component, which loads the `.env` files and handles the requests
(it's also needed for the worker mode of FrankenPHP).
To add it to an older application:

```console
composer require symfony/dotenv symfony/runtime
```

Then create `.env` if there isn't one, with `APP_ENV=dev`.

Next, replace `public/index.php` with:

```php
<?php

use App\Kernel;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
```

And `bin/console` with:

```php
#!/usr/bin/env php
<?php

use App\Kernel;
use Gnugat\MicroFrameworkBundle\Service\KernelApplication as Application;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    $kernel = new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);

    return new Application($kernel);
};
```

## Without Symfony Flex

In `config/bundles.php`, replace:

* `Symfony\Bundle\FrameworkBundle\FrameworkBundle`
* with `Gnugat\MicroFrameworkBundle\GnugatMicroFrameworkBundle`

Delete `config/routes/framework.yaml` if there's one, as it needs `FrameworkBundle`.

To compile the `.env` files, add this command in `config/services.yaml`, then run `bin/console dotenv:dump prod`:

```yaml
services:
    Symfony\Component\Dotenv\Command\DotenvDumpCommand:
        arguments: ['%kernel.project_dir%']
        autoconfigure: true
```
