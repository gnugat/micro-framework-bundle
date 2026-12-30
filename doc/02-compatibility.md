# Compatibility

> **TL;DR**: Bundles that only integrate libraries are recommended.

[Symfony](https://symfony.com) has a large community which is very keen at contributing,
resulting in a considerable number of bundles.

Those usually embed any of the following:

* Controllers, along with their routing configuration
* Commands
* DependencyInjection configuration, including CompilerPass
* EventListeners

They can also include resources such as templates, assets and schema.

Are they all compatible with `MicroFrameworkBundle`?

> **Note**: To find Symfony bundles, have a look at
> [packagist](https://packagist.org/?type=symfony-bundle).

## Officially Supported Bundles

First of all, here's a list of bundles `MicroFrameworkBundle` commits to support:

* [symfony/monolog-bundle](https://symfony.com/doc/current/logging.html)

These may change in the future.

## Criteria of compatibility

`MicroFrameworkBundle` has a highly opinionated take on third party bundles:
it expects them to be "micro bundles".
This would typically be bundles registering a third party library services into
the Dependency Injection Container.

> **Note**: Most bundles specify `symfony/framework-bundle` as a composer dependency,
> when they could instead specify only the components they actually depend on.
>
> They might still be compatible with `MicroFrameworkBundle` (but they'll download
> `symfony/framework-bundle` and add its classes to the autoloader).
>
> This could be solved by contributing to them. Here's an example:
>
> * an empty bundle only requires the `symfony/http-kernel` and `symfony/dependency-injection`
> * a bundle providing Event Listeners also requires `symfony/event-dispatcher`
> * a bundle embedding YAML configuration also requires `symfony/yaml`

In the next sub-sections we're going to review `FrameworkBundle` specific features
that third party bundles might depend on, and see how this can affect compatibility
as well as how to fix it.

### Autoconfiguration

Services with the following interfaces, parent classes and attributes are
automatically tagged, when `autoconfigure` is enabled:

* console: `Command` and `#[AsCommand]` (including invokable commands, and methods)
* event dispatcher: `EventDispatcherInterface`, `EventSubscriberInterface` and `#[AsEventListener]`
* HTTP kernel: `CacheClearerInterface`, `CacheWarmerInterface` and `DataCollectorInterface`
* config: `ResourceCheckerInterface`
* dependency injection: `EnvVarLoaderInterface`, `EnvVarProcessorInterface`, `ServiceLocator`,
  `ServiceSubscriberInterface` and `ResetInterface`
* routing: `#[Route]` (it also makes the controller public) and `#[AsRouteLoader]`

Bundles that rely on `FrameworkBundle` to tag anything else (e.g. message
handlers, validators or normalizers) need these services to be tagged manually.

### Autowiring

These services can be autowired, by using their type:

* clock: `ClockInterface` (from the Clock component and PSR-20), when `symfony/clock` is installed
* config: `FileLocator` (from the DependencyInjection component)
* dependency injection: `ContainerBagInterface`, `ParameterBagInterface` and `ServicesResetterInterface`
* event dispatcher: `EventDispatcherInterface` (from the Symfony Contracts and PSR-14),
  and `ListenerIntrospectionInterface`
* filesystem: `Filesystem`
* HTTP foundation: `RequestStack`
* HTTP kernel: `HttpKernelInterface` and `KernelInterface`
* routing: `RouterInterface`, `UrlGeneratorInterface` and `RequestContext`

### Debug Toolbar and Profiler

The debug toolbar isn't provided by `MicroFrameworkBundle` as it would add a
dependency on frontend tools (which we might not need if we're only creating APIs).

It is still possible to install it by registering `DataCollectors` as well as the
`Profiler`.

> **Note**: The `ErrorHandler` component is used for the [error pages](03-http.md).

### HttpCache

No extensions for HttpCache are provided and ESI/fragments are not registered.

### Console

`FrameworkBundle` provides its own Console `Application` that wraps the
Kernel to access its registered bundles.

`MicroFrameworkBundle` has its own: `Gnugat\MicroFrameworkBundle\Service\KernelApplication`.

> **Note**: Commands with a direct dependency on `FrameworkBundle`'s console `Application`
> are incompatible with `MicroFrameworkBundle`.

### Missing Dependencies

To follow the "add what you need" micro framework philosophy, `symfony/cache`
isn't installed, although `FrameworkBundle` requires it.

`FrameworkBundle` also has some configuration for many optional components.
`MicroFrameworkBundle` doesn't have any for these ones, so their services have to
be set up manually:

* `symfony/asset` and `symfony/asset-mapper`
* `symfony/form`
* `symfony/html-sanitizer`
* `symfony/http-client`
* `symfony/lock` and `symfony/semaphore`
* `symfony/mailer` and `symfony/mime`
* `symfony/messenger`
* `symfony/notifier`
* `symfony/property-access` and `symfony/property-info`
* `symfony/rate-limiter`
* `symfony/scheduler`
* `symfony/security-csrf`
* `symfony/serializer`
* `symfony/stopwatch`
* `symfony/translation`
* `symfony/uid`
* `symfony/validator`
* `symfony/web-link`
* `symfony/workflow`

## Conclusion

A micro framework requires micro bundles. Most third party bundles might not be
compatible with `MicroFrameworkBundle` because of:

* their hard dependency on `FrameworkBundle` specific classes (`AbstractController`, `Console\Application`, etc)
* their tendency to try to solve 80% of most use cases, instead of following a "add what you need" philosophy

But with a bit of work they can be used.

Good bundle candidates would be ones that simply integrate a library into Symfony's
Dependency Injection Container, for example `symfony/monolog-bundle`.
