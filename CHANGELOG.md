# CHANGELOG

## 8.2.0: first stable version

* made 0.12.5 the first stable version for Symfony 8.2: the version numbers are now the same as Symfony's
  (see [versioning](VERSIONING.md))

**BREAKING**: for the applications that use 8.0 or 8.1 (previously 0.10 and 0.11), here's what has to be changed:

* move the files from `config/routings/` to `config/routes/`, which is now used as in Symfony.
  The `#[Route]` attributes are then still loaded, unless there's a `config/routes.yaml`
* delete `config/routes/framework.yaml` if there's one, as it's now loaded and needs `FrameworkBundle`
* use the new names of the routes that don't have one, for example to generate their URL:
  they're now the same as with `FrameworkBundle`
  (e.g. `app_article_show` instead of `app_controller_articlecontroller_show`)
* use `#[AsCommand]` for the commands from `Bundle::registerCommands()`, which aren't loaded anymore
* remove the controller attributes that were ignored (e.g. `#[Cache]`), as the container can't be compiled with them anymore
* add `--no-warmup` to `cache:clear` if the cache shouldn't be warmed up, as it now is by default

## 8.1.0: first stable version

* made 0.11.3 the first stable version for Symfony 8.1: the version numbers are now the same as Symfony's
  (see [versioning](VERSIONING.md))

## 8.0.0: first stable version

* made 0.10.1 the first stable version for Symfony 8.0: the version numbers are now the same as Symfony's
  (see [versioning](VERSIONING.md))

## 7.4.0: first stable version

* made 0.9.13 the first stable version for Symfony 7.4: the version numbers are now the same as Symfony's
  (see [versioning](VERSIONING.md))
* requires Symfony 7.4 (use 0.9 with the older versions of Symfony 7)

## 6.4.0: first stable version

* made 0.8.5 the first stable version for Symfony 6.4: the version numbers are now the same as Symfony's
  (see [versioning](VERSIONING.md))
* requires Symfony 6.4 and PHP 8.1 (use 0.8 with the older versions of Symfony 6)

## 5.4.0: first stable version

* made 0.7.2 the first stable version for Symfony 5.4: the version numbers are now the same as Symfony's
  (see [versioning](VERSIONING.md))

## 4.4.0: first stable version

* made 0.6.2 the first stable version for Symfony 4.4: the version numbers are now the same as Symfony's
  (see [versioning](VERSIONING.md))

## 0.12.5: test tools

* added `SingletonTestKernel`, to keep the kernel in memory between tests and to run commands in them
* added `StderrApplicationTester`, which captures the errors of commands separately
* made the private services public in the `test` environment, so that tests can get them from the container

## 0.12.4: Symfony's component bundles

* **BREAKING**: loaded the routes from the same files as Symfony, `config/routes.yaml` and `config/routes/`,
  instead of `config/routings/`:
    * move the files from `config/routings/` to `config/routes/`
      (or set `resource: '%kernel.project_dir%/config/routings/'` and `type: directory` in the `router` configuration)
    * if there's no `config/routes.yaml`, the routes of the controllers are loaded too
    * delete `config/routes/framework.yaml` if there's one, as it needs `FrameworkBundle`
* **BREAKING**: built `KernelApplication` on the `Application` from the Console component:
    * commands from `Bundle::registerCommands()` (deprecated in Symfony 8.1) aren't loaded anymore, use `#[AsCommand]`
    * when a command can't be created, the console stops with its error, instead of displaying it as a warning
* built on the bundles from Symfony's components: `ServicesBundle`, `ConsoleBundle` and `RouterBundle`
* fixed the compile error when using the other ones (e.g. `CacheBundle`, `HttpClientBundle`, `LockBundle`)
* added the `router` configuration key (e.g. `default_uri`, `strict_requirements`, `utf8`).
  The `router.resource` and `router.resource_type` parameters can still be used
* fixed routes with UTF-8 characters: requirements such as `.` or `\w+` now match them (e.g. `é`).
  They don't match invalid UTF-8 anymore, and `\d+` matches the digits of all alphabets (e.g. `٣`):
  add the `utf8` option to a route, with `false`, to get the previous behaviour
* fixed the exception when generating a URL with a parameter that doesn't match the requirements of the route:
  it's now only thrown when debugging
* fixed `#[AsRoutingConditionService]`: the services with this attribute can be used in the conditions of routes
* changed the names of the routes without one, they're now the same as with FrameworkBundle
  (e.g. `app_article_show` instead of `app_controller_articlecontroller_show`)
* added support for services as method arguments of commands
* fixed the compile error with SecurityBundle: stateless firewalls and `#[IsGranted]` can now be used
* fixed the compile error with TwigBundle: templates can now be used, including for the error pages
* the container can't be compiled anymore when `#[IsGranted]` or `#[IsCsrfTokenValid]` would be ignored
* added the `debug:dotenv` command, and autoconfiguration for `LoggerAwareInterface`
* fixed the PHP warnings which displayed an error page in the `prod` environment, with the Runtime component:
  they're now only logged, as with FrameworkBundle. In debug mode, they still display an error page
* `cache:clear` now also warms up the cache, as with FrameworkBundle. Use `--no-warmup` to get the previous behaviour
* added the classes from the cache warmers (e.g. the ones of the router) to the preloaded ones
* cache clearers and warmers now follow the priority of their tag
* `ClockInterface` can only be autowired when `symfony/clock` isn't a development dependency
* rewrote the documentation: new Performance and Tests pages, and a test for each bundle in the Compatibility page
* measured the benchmark with FrankenPHP, in classic and worker modes
* a "Hello World" answers about 5% fewer requests per second than with 0.12.3, mostly because
  the bundle now configures the error handler from the Runtime component (it can be disabled, see the Performance page)

## 0.12.3: error pages

* added error pages for exceptions (instead of a 500 with an empty page), which are also logged.
  Set the `http_kernel.error_controller` parameter to use your own controller, or to `~` to get the previous behaviour
* added logs for the errors from commands
* added redirects for trailing slashes and for `https` routes, and support for the `redirect_to_route` route key
* added autowiring for `ClockInterface`, when `symfony/clock` is installed
* added support for `#[AsRouteLoader]`
* fixed controller attributes that were silently ignored (e.g. `#[IsSignatureValid]`): the container can't be compiled
  when a service uses them
* cached the routes in the build directory, and cleared it with `cache:clear`
* documented the simplified kernel, trusted proxies, locales, preloading and FrankenPHP

## 0.12.2: `DEFAULT_URI`

* used the `DEFAULT_URI` environment variable for the URLs generated in commands
* documented environment variables, and how to use Dotenv

## 0.12.1: router from the Routing component

* used the router from the Routing component's `DependencyInjection` namespace: the route loaders
  aren't created on each request anymore, only when the routes aren't cached
* added support for `%parameters%` in routes (a `%` has to be escaped with another one: `%%`)

## 0.12.0: Symfony 8.2

* requires Symfony 8.2 (use 0.11 with Symfony 8.1)
* deprecated the autowiring of `EventDispatcherInterface` from the EventDispatcher component
  (as in Symfony 8.2), use the one from the Symfony Contracts instead
* added autowiring for `ListenerIntrospectionInterface`
* added Symfony 8.2 to the benchmark, and styled the tables of the website

## 0.11.3: UTF-8 routes, error pages and services in commands

These come from 0.12, for the applications that use Symfony 8.1:

* fixed routes with UTF-8 characters: requirements such as `.` or `\w+` now match them (e.g. `é`).
  They don't match invalid UTF-8 anymore, and `\d+` matches the digits of all alphabets (e.g. `٣`):
  add the `utf8` option to a route, with `false`, to get the previous behaviour
* fixed the PHP warnings which displayed an error page in the `prod` environment, with the Runtime component:
  they're now only logged, as with FrameworkBundle. In debug mode, they still display an error page
* added error pages for exceptions (instead of a 500 with an empty page), which are also logged.
  Set the `http_kernel.error_controller` parameter to use your own controller, or to `~` to get the previous behaviour
* added logs for the errors from commands
* added support for services as method arguments of commands
* fixed `#[IsGranted]` and `#[IsCsrfTokenValid]` from SecurityBundle, which were ignored when PHP had already loaded the class
  of FrameworkBundle's listener of controller attributes: these controllers could then be accessed by everyone

## 0.11.2: benchmark evolution

* added the evolution of the benchmark, from Symfony 4.4 to 8.1

## 0.11.1: Symfony 8.1 benchmark

* added Symfony 8.1 to the 2026 benchmark

## 0.11.0: Symfony 8.1

* requires Symfony 8.1 (use 0.10.0 with Symfony 8.0)
* fixed the deprecation of `Bundle::registerCommands()`, it's now only called for the bundles that override it
* fixed the deprecation of the `FileLocator` from the HttpKernel component,
  by using the one from the DependencyInjection component
* fixed the services that implement `ResetInterface`: they're now reset between requests
* fixed the services that implement `EnvVarLoaderInterface`: their environment variables can now be used
* added support for commands from methods: `#[AsCommand]` can be used on the methods of a class,
  which doesn't extend `Command`
* controllers with the `#[Route]` attribute are now public (`public: true` isn't needed anymore)
* added autowiring for `UrlGeneratorInterface`, `ParameterBagInterface`, `ContainerBagInterface`, `Filesystem`,
  and for the PSR and Contracts versions of `EventDispatcherInterface`
* added autoconfiguration for `ServiceSubscriberInterface`

## 0.10.1: UTF-8 routes and error pages

These come from 0.12, for the applications that use Symfony 8.0:

* fixed routes with UTF-8 characters: requirements such as `.` or `\w+` now match them (e.g. `é`).
  They don't match invalid UTF-8 anymore, and `\d+` matches the digits of all alphabets (e.g. `٣`):
  add the `utf8` option to a route, with `false`, to get the previous behaviour
* fixed the PHP warnings which displayed an error page in the `prod` environment, with the Runtime component:
  they're now only logged, as with FrameworkBundle. In debug mode, they still display an error page
* added error pages for exceptions (instead of a 500 with an empty page), which are also logged.
  Set the `http_kernel.error_controller` parameter to use your own controller, or to `~` to get the previous behaviour
* added logs for the errors from commands

## 0.10.0: Symfony 8 support

* Upgraded support to Symfony 8
* Upgraded support to PHP 8.4 (accordingly with Symfony 8)
* Upgraded tests to PHPUnit 13

- Removed support for Symfony 7
- Removed `KernelApplication::add()`, as it's been removed from Symfony 8 (use `addCommand()` instead)
- Removed support for XML routes, as they've been removed from Symfony 8 (use YAML, PHP or attributes instead)

## 0.9.13: UTF-8 routes and PHP warnings

* fixed routes with UTF-8 characters: requirements such as `.` or `\w+` now match them (e.g. `é`).
  They don't match invalid UTF-8 anymore, and `\d+` matches the digits of all alphabets (e.g. `٣`):
  add the `utf8` option to a route, with `false`, to get the previous behaviour
* fixed the PHP warnings which displayed an error page in the `prod` environment, with the Runtime component:
  they're now only logged, as with FrameworkBundle. In debug mode, they still display an error page

## 0.9.12: error pages

These come from 0.12, for the applications that use Symfony 7:

* added error pages for exceptions (instead of a 500 with an empty page), which are also logged.
  Set the `http_kernel.error_controller` parameter to use your own controller, or to `~` to get the previous behaviour
* added logs for the errors from commands
* added redirects for trailing slashes and for `https` routes
* used the `DEFAULT_URI` environment variable for the URLs generated in commands
* added autowiring for `UrlGeneratorInterface`, and for `ClockInterface` when `symfony/clock` is installed
* added the reset of services between requests, when the application stays in memory (e.g. FrankenPHP)
* fixed controller attributes that were silently ignored (`#[Cache]` and `#[IsSignatureValid]`):
  the container can't be compiled when a service uses them
* cached the routes in the build directory, and cleared it with `cache:clear`
* documented environment variables, trusted proxies, locales, preloading and FrankenPHP

## 0.9.11: empty routings directory

* fixed applications that have an empty `config/routings/` directory: their routes are now loaded
  from the controllers (Symfony 7.4), as when there's no directory

## 0.9.10: routes from controllers

* fixed routes in debug mode: they're now refreshed when the configuration or the controllers change
  (`cache:clear` was needed)
* added support for the `routing.controllers` resource (Symfony 7.4), to load the routes
  from the services that have the `#[Route]` attribute.
  It's used by default when there's no `config/routings/` directory

## 0.9.9: invokable commands

* added support for invokable commands (Symfony 7.3): classes with `#[AsCommand]`
  and an `__invoke()` method, which don't extend `Command`

## 0.9.8: fixed internal Extension

* extended the `Extension` class from the DependencyInjection component,
  as the one from HttpKernel is internal since Symfony 7.1

## 0.9.7: build directory for cache warmers

* `cache:warmup` now also gives the build directory (`kernel.build_dir`) to the cache warmers

## 0.9.6: handled PHP errors

* added `http_kernel.handle_all_throwables` parameter: PHP errors (e.g. `TypeError`)
  now go through the `kernel.exception` event, like exceptions do
  (set it to `false` to get the previous behaviour)
* fixed the deprecation of `Application::add()` in Symfony 7.4, by using `addCommand()`
* fixed the display of errors when commands can't be registered

## 0.9.5: fixed cache:warmup and #[AsEventListener]

* fixed `cache:warmup`, it now warms up the cache of the router
* fixed `#[AsEventListener]` when the event is only given by the type of the
  argument of the method

## 0.9.4: dropped controller method arguments

* controller methods now can only receive a Request argument

## 0.9.3: fixed missing logger

* removed `ContainerControllerResolver`'s dependency on `@logger`
  (we don't have a logger set up, by default)

## 0.9.2: autowiring

* added support for autowiring (including Controller as autowired services)

## 0.9.1: routing attributes

* added support for routing attributes (`#[Route()]`)

## 0.9.0: Symfony 7 support

* Upgraded support to Symfony 7
* Upgraded support to PHP 8.2 (accordingly with Symfony 7)
* Upgraded tests to PHPUnit 11

- Removed ExitCode (use Symfony\Component\Console\Command constants instead)
- Removed support for `ContainerAwareCommand`, as it's been removed from Symfony 7

## 0.8.5: UTF-8 routes and PHP warnings

* fixed routes with UTF-8 characters: requirements such as `.` or `\w+` now match them (e.g. `é`).
  They don't match invalid UTF-8 anymore, and `\d+` matches the digits of all alphabets (e.g. `٣`):
  add the `utf8` option to a route, with `false`, to get the previous behaviour
* fixed the PHP warnings which displayed an error page in the `prod` environment, with the Runtime component:
  they're now only logged, as with FrameworkBundle. In debug mode, they still display an error page

## 0.8.4: error pages

These come from 0.12, for the applications that use Symfony 6:

* added error pages for exceptions (instead of a 500 with an empty page), which are also logged.
  Set the `http_kernel.error_controller` parameter to use your own controller, or to `~` to get the previous behaviour
* added logs for the errors from commands
* added redirects for trailing slashes and for `https` routes
* used the `DEFAULT_URI` environment variable for the URLs generated in commands
* added autowiring for `UrlGeneratorInterface`, and for `ClockInterface` when `symfony/clock` 6.3 is installed
* added autoconfiguration for `EnvVarLoaderInterface`, `EnvVarProcessorInterface` and `ResetInterface`
* added the reset of services between requests, when the application stays in memory (e.g. FrankenPHP)
* fixed the `#[Cache]` controller attribute, which was silently ignored: the container can't be compiled
  when a service uses it
* fixed the deprecations of the classes from the bundle in Symfony 6.4
* cached the routes in the build directory, and cleared it with `cache:clear`
* documented environment variables, trusted proxies, locales, preloading and FrankenPHP

## 0.8.3: fixed routing deprecations

* fixed the deprecations of the `Annotation*Loader` classes in Symfony 6.4, by using the `Attribute*Loader` ones
  (requires `symfony/routing` 6.4)

## 0.8.2: added handle_all_throwables parameter

* added `http_kernel.handle_all_throwables` parameter: set it to `true` for PHP
  errors (e.g. `TypeError`) to go through the `kernel.exception` event, like
  exceptions do (requires Symfony 6.2)
* fixed commands that only set their name in `configure()`: they weren't registered
* fixed the display of errors when commands can't be registered
* removed cache files added by mistake in 0.8.1

## 0.8.1: backports from 0.9

* fixed `cache:warmup`, it now warms up the cache of the router
* added support for controllers as services with the `Class::method` format
* added support for routing attributes (`#[Route()]`)
* added autoconfiguration for commands, event subscribers and `#[AsEventListener]`
* allowed event listeners to use the class of the event instead of its name

## 0.8.0: Symfony 6 support

* Upgraded support to Symfony 6
* Upgraded support to PHP 8.0 (accordingly with Symfony 6)
* Upgraded tests to PHPUnit 9
* Added PHP CS Fixer for development purposes

## 0.7.2: UTF-8 routes and PHP warnings

* fixed routes with UTF-8 characters: requirements such as `.` or `\w+` now match them (e.g. `é`).
  They don't match invalid UTF-8 anymore, and `\d+` matches the digits of all alphabets (e.g. `٣`):
  add the `utf8` option to a route, with `false`, to get the previous behaviour
* fixed the PHP warnings which displayed an error page in the `prod` environment, with the Runtime component:
  they're now only logged, as with FrameworkBundle. In debug mode, they still display an error page

## 0.7.1: error pages

These come from the next versions, for the applications that use Symfony 5 (it now requires Symfony 5.4):

* allowed PHP 8
* added error pages for exceptions (instead of a 500 with an empty page), which are also logged.
  Set the `http_kernel.error_controller` parameter to use your own controller, or to `~` to get the previous behaviour
* added logs for the errors from commands
* added redirects for trailing slashes and for `https` routes
* used the `DEFAULT_URI` environment variable for the URLs generated in commands
* added support for controllers as services with the `Class::method` format
* added support for routing attributes (`#[Route()]`), from PHP 8
* added autowiring for `UrlGeneratorInterface`, and for `ClockInterface` when `symfony/clock` 6.3 is installed
* added autoconfiguration for commands, event subscribers, `#[AsEventListener]`, `EnvVarLoaderInterface`,
  `EnvVarProcessorInterface` and `ResetInterface`
* added the reset of services between requests, when the application stays in memory (e.g. FrankenPHP)
* allowed event listeners to use the class of the event instead of its name
* fixed `cache:warmup`, it now warms up the cache of the router
* fixed commands that only set their name in `configure()`: they weren't registered
* fixed the display of errors when commands can't be registered
* cached the routes in the build directory, and cleared it with `cache:clear`
* documented the installation with Symfony's skeleton, environment variables, trusted proxies, locales,
  preloading and FrankenPHP

## 0.7.0: Symfony 5 support

* Upgraded support to Symfony 5
* Upgraded support to PHP 7.2 (accordingly with Symfony 5)
* Upgraded tests to PHPUnit 8
* added `Gnugat\MicroFrameworkBundle\Console\ExitCode`

> **BC breaks**:
>
> * dropped support for Symfony 4
> * dropped support for `league/tactician-bundle`
> * dropped support for PHP 7.1 (accordingly with Symfony 5)

## 0.6.2: UTF-8 routes and PHP warnings

* fixed routes with UTF-8 characters: requirements such as `.` or `\w+` now match them (e.g. `é`).
  They don't match invalid UTF-8 anymore, and `\d+` matches the digits of all alphabets (e.g. `٣`):
  add the `utf8` option to a route, with `false`, to get the previous behaviour
* fixed the PHP warnings which displayed an error page in the `prod` environment, with the Runtime component:
  they're now only logged, as with FrameworkBundle. In debug mode, they still display an error page

## 0.6.1: error pages

These come from the next versions, for the applications that use Symfony 4 (it now requires Symfony 4.4):

* allowed PHP 8
* added error pages for exceptions (instead of a 500 with an empty page), which are also logged.
  Set the `http_kernel.error_controller` parameter to use your own controller, or to `~` to get the previous behaviour
* added logs for the errors from commands
* added redirects for trailing slashes and for `https` routes
* used the `DEFAULT_URI` environment variable for the URLs generated in commands
* added support for controllers as services with the `Class::method` format
* added autowiring for `UrlGeneratorInterface`, and for `ClockInterface` when `symfony/clock` 6.3 is installed
* added autoconfiguration for commands, event subscribers, `EnvVarLoaderInterface`, `EnvVarProcessorInterface`
  and `ResetInterface`
* added the reset of services between requests, when the same kernel handles many of them
* allowed event listeners to use the class of the event instead of its name
* used the `config/routings` directory of the project for the routes, when there isn't any next to the kernel
* fixed `cache:warmup`, it now warms up the cache of the router
* fixed commands that only set their name in `configure()`: they weren't registered
* fixed the display of errors when commands can't be registered
* fixed the deprecations of Symfony 4.4
* documented the installation with Symfony's skeleton, environment variables, trusted proxies, locales and preloading

## 0.6.0: Symfony 4 support

## 0.5.2: OS X cache clear

* Used `Filesystem` to make cache clear compatible with OS X (thanks @Edwin-Luijten)

## 0.5.1: Get Kernel

* added `getKernel()` to `KernelApplication` (thanks @Edwin-Luijten)

## 0.5.0: Cache clear & warmup

* added `cache:warmup` command
* added `cache:clear` command

## 0.4.0: Commands

* added support for `ContainerAwareCommand`
* added support for `Command` not registered as services

> **BC breaks**:
>
> * `Gnugat\MicroFrameworkBundle\Console\KernelApplication` has been
>   moved to `Gnugat\MicroFrameworkBundle\Service\KernelApplication`

## 0.3.0: Console

* added support for `console.command` tag
* added `KernelApplication`

## 0.2.0: Supported Bundles

* added support for `league/tactician-bundle`
* added support for `symfony/monolog-bundle`

## 0.1.0: HttpKernel
