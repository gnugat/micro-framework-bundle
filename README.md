# Symfony Micro Framework Bundle

A replacement of the official FrameworkBundle allowing Symfony to be used as a
micro-framework which follows the "add what you need" philosophy.

## Installation

Replace `FrameworkBundle` by `MicroFrameworkBundle`, using [Composer](https://getcomposer.org/download):

```console
composer remove --no-scripts symfony/framework-bundle
composer require --no-scripts gnugat/micro-framework-bundle:^0.12
```

Symfony Flex updates `config/bundles.php`
([here's what to do without it](doc/01-installation.md#without-symfony-flex)).

Then set up autowiring / autoconfigure in `config/services.yaml`:

```yaml
services:
    _defaults:
        autowire: true
        autoconfigure: true

    App\:
        resource: '../src/'
```

That's it: the routes are loaded from the `#[Route]` attribute of your controllers.

See [Installation](doc/01-installation.md) for the other steps (kernel, console, environment variables, etc).

## Features

* micro framework spirit, including:
    * "add what you need" philosophy
    * few dependencies
    * small API
    * small footprint for better performance (see [Benchmark](doc/12-benchmark-2026.md))
* all mod cons, including:
    * autowiring/autoconfiguration (e.g. `#[AsCommand]` and `#[AsEventListener]`)
    * routing attributes (e.g. `#[Route]`, `#[AsRouteLoader]` and `#[AsRoutingConditionService]`)
    * FrankenPHP and its worker mode (see [Production](doc/04-production.md))
* compatible with most third party bundles (see [Compatibility](doc/02-compatibility.md))
* there are however some intentional incompatibilities (see [Incompatibility](doc/20-incompatibility.md))

## Want to know more?

You can see the current and past versions using one of the following:

* the `git tag` command
* the [releases page on Github](https://github.com/gnugat/micro-framework-bundle/releases)
* the file listing the [changes between versions](CHANGELOG.md)

And finally some meta documentation:

* [copyright and MIT license](LICENSE)
* [versioning and branching models](VERSIONING.md)
* [contribution instructions](CONTRIBUTING.md)

> **Note**: Some logic has been taken from Symfony FrameworkBundle and modified,
> all attributions go to Fabien Potencier and the contributors.
