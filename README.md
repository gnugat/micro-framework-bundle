# Symfony Micro Framework Bundle

Replace the official FrameworkBundle with this,
to allow Symfony to be used as a micro framework.

> **Note**: in a "Hello World" application, we measured 1.4x the requests per second of FrameworkBundle,
> and 1.3x in FrankenPHP's worker mode (see [Benchmark](doc/03-benchmark.md)).

## Installation

Use [Composer](https://getcomposer.org/download):

```console
# Created with symfony/skeleton? Then remove FrameworkBundle first
composer remove --no-scripts symfony/framework-bundle

composer require --no-scripts gnugat/micro-framework-bundle
```

More instructions in the [Installation](doc/01-installation.md) page,
especially for existing projects
(when removing FrameworkBundle, Flex removes other stuff that needs to be re-added).

## Features

* micro framework spirit, including:
    * "add what you need" philosophy
    * minimum dependencies
    * small API
    * small footprint for better performance (see [Benchmark](doc/03-benchmark.md))
* all mod cons, including:
    * autowiring/autoconfiguration (e.g. `#[AsCommand]` and `#[AsEventListener]`)
    * routing attributes (e.g. `#[Route]`, `#[AsRouteLoader]` and `#[AsRoutingConditionService]`)
    * FrankenPHP and its worker mode (see [Performance](doc/02-performance.md#worker-mode))
* compatible with most third party bundles (see [Compatibility](doc/04-compatibility.md))
* there are however some intentional incompatibilities (see [Incompatibility](doc/05-incompatibility.md))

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
