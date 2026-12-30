# Symfony Micro Framework Bundle

A replacement of the official FrameworkBundle allowing Symfony to be used as a
micro-framework which follows the "add what you need" philosophy.

## Installation

First install it using [Composer](https://getcomposer.org/download):

```console
composer require gnugat/micro-framework-bundle:^0.9
```

Then enable it in your application, for example by adding it in `config/bundles.php`:

```php
<?php

return [
    \Gnugat\MicroFrameworkBundle\GnugatMicroFrameworkBundle::class => ['all' => true],
];
```

Next, set up autowiring / autoconfigure in `config/services.yaml`:

```yaml
services:
    _defaults:
        autowire: true
        autoconfigure: true

    App\:
        resource: '../src/'
        exclude:
            - '../src/DependencyInjection/'
            - '../src/Entity/'
            - '../src/AppKernel.php'

    # Controllers have to be marked as "public"
    App\Controller\:
        resource: '../src/Controller/'
        public: true
```

That's it: the routes are loaded from the `#[Route]` attribute of your controllers.

With Symfony 7.3 and lower, this has to be enabled in `config/routings/attributes.yaml`:

```yaml
controllers:
    resource:
        path: ../../src/Controller/
        namespace: App\Controller
    type: attribute
```

[More information](doc/01-installation.md)

## Features

* compatible with most third party bundles, [more information](doc/02-compatibility.md)
* micro framework spirit, including:
    * "add what you need" philosophy
    * few dependencies
    * small API
    * small footprint for better performance
    * [more information](doc/12-benchmark-2026.md)
* supports autowiring/autoconfiguration (including `#[AsCommand]` and `#[AsEventListener]`)
* supports Routing Attributes
* error pages, redirects, trusted proxies and locales, [more information](doc/03-http.md)
* runs on FrankenPHP, [more information](doc/04-production.md)
* there are however some intentional incompatibilities, [more information](doc/20-incompatibility.md)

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
