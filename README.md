# Symfony Micro Framework Bundle

A replacement of the official FrameworkBundle allowing Symfony to be used as a
micro-framework which follows the "add what you need" philosophy.

## Installation

First install it using [Composer](https://getcomposer.org/download):

```console
composer require gnugat/micro-framework-bundle:^0.6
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

Finally add the routes in the `config/routings` directory, for example in `config/routings/hello.yaml`:

```yaml
hello:
    path: /hello
    controller: App\Controller\HelloController::hello
    methods: [GET]
```

[More information](doc/01-installation.md)

## Features

* compatible with most third party bundles, [more information](doc/02-compatibility.md)
* supports autoconfiguration of commands and event subscribers
* error pages, redirects, trusted proxies and locales, [more information](doc/04-http.md)
* preloading, and services reset between requests, [more information](doc/05-production.md)
* micro framework spirit, including:
    * "add what you need" philosophy
    * few dependencies
    * small API
    * small footprint for better performance
    * [more information](doc/03-benchmark.md)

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
