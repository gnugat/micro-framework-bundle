# CHANGELOG

## 4.4.0: first stable version

* made 0.6.2 the first stable version for Symfony 4.4: the version numbers are now the same as Symfony's
  (see [versioning](VERSIONING.md))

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
