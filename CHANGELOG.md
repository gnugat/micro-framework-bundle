# CHANGELOG

## 6.4.0: first stable version

* made 0.8.5 the first stable version for Symfony 6.4: the version numbers are now the same as Symfony's
  (see [versioning](VERSIONING.md))
* requires Symfony 6.4 and PHP 8.1 (use 0.8 with the older versions of Symfony 6)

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
