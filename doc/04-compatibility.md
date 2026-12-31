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

* console: `Command`, `#[AsCommand]` (including invokable commands, and methods),
  `ValueResolverInterface` and `#[AsTargetedValueResolver]`
* event dispatcher: `EventDispatcherInterface`, `EventSubscriberInterface` and `#[AsEventListener]`
* HTTP kernel: `CacheClearerInterface`, `CacheWarmerInterface` and `DataCollectorInterface`
* config: `ResourceCheckerInterface`
* dependency injection: `EnvVarLoaderInterface`, `EnvVarProcessorInterface`, `ServiceLocator`,
  `ServiceSubscriberInterface` and `ResetInterface`
* logger: `LoggerAwareInterface`, when there's a logger
* routing: `#[Route]` (it also makes the controller public), `#[AsRouteLoader]`
  and `#[AsRoutingConditionService]`

Bundles that rely on `FrameworkBundle` to tag anything else (e.g. message handlers, validators or normalizers)
need the [bundle of the component](#symfony-components), or these services to be tagged manually.

### Autowiring

These services can be autowired, by using their type:

* clock: `ClockInterface` (from the Clock component and PSR-20), when `symfony/clock` is installed
  (and isn't a development dependency)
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

> **Note**: The `ErrorHandler` component is used for the [error pages](05-incompatibility.md#error-pages).

### HttpCache

No extensions for HttpCache are provided and ESI/fragments are not registered.

### Console

`FrameworkBundle` provides its own Console `Application` that wraps the
Kernel to access its registered bundles.

`MicroFrameworkBundle` has its own: `Gnugat\MicroFrameworkBundle\Service\KernelApplication`.

> **Note**: Commands with a direct dependency on `FrameworkBundle`'s console `Application`
> are incompatible with `MicroFrameworkBundle`.

### SecurityBundle

`symfony/security-bundle` can be used with stateless firewalls (e.g. `http_basic` and `access_token`),
`access_control` and `#[IsGranted]`:

```console
composer require --no-scripts symfony/security-bundle
rm config/packages/csrf_protection.yaml
```

> **Note**: `config/packages/csrf_protection.yaml` is created by Symfony Flex, but it needs `FrameworkBundle`.

Then add `stateless: true` to the firewall in `config/packages/security.yaml`.

Form login, sessions and CSRF tokens need more configuration, as `MicroFrameworkBundle` doesn't provide any for sessions.

### DoctrineBundle

`doctrine/doctrine-bundle` isn't needed to use [Doctrine DBAL](02-performance.md#database), but it can be used for the ORM:

```console
composer require --no-scripts doctrine/doctrine-bundle doctrine/orm symfony/monolog-bundle
rm config/packages/framework.yaml config/routes/framework.yaml
```

> **Note**: `doctrine/doctrine-bundle` requires `symfony/framework-bundle`,
> so Symfony Flex registers `FrameworkBundle` and creates its configuration.
>
> It also needs a logger when debugging, here the one from `symfony/monolog-bundle`.

Then edit `config/bundles.php` by replacing `FrameworkBundle` with `CacheBundle`, which `config/packages/doctrine.yaml` uses:

```php
<?php

return [
    Gnugat\MicroFrameworkBundle\GnugatMicroFrameworkBundle::class => ['all' => true],
    Symfony\Component\Cache\CacheBundle::class => ['all' => true],
    Doctrine\Bundle\DoctrineBundle\DoctrineBundle::class => ['all' => true],
    Symfony\Bundle\MonologBundle\MonologBundle::class => ['all' => true],
];
```

### Symfony components

To follow the "add what you need" micro framework philosophy, `symfony/cache`
isn't installed, although `FrameworkBundle` requires it.

Since Symfony 8.2, the components have their own bundle, with their configuration and services.
To use one of them, for example the Lock component:

1. install it: `composer require symfony/lock`
2. add its bundle in `config/bundles.php`:

```php
<?php

return [
    Gnugat\MicroFrameworkBundle\GnugatMicroFrameworkBundle::class => ['all' => true],
    Symfony\Component\Lock\LockBundle::class => ['all' => true],
];
```

3. if needed, configure it in `config/packages/lock.yaml`, without the `framework` key:

```yaml
lock: 'flock'
```

These bundles can be used with `MicroFrameworkBundle`:

* `AssetBundle`, and `AssetMapperBundle` (it needs a logger, for example the one from `symfony/monolog-bundle`)
* `CacheBundle`
* `HtmlSanitizerBundle`
* `HttpClientBundle`
* `JsonPathBundle`, `JsonSchemaBundle` and `JsonStreamerBundle`
* `KeyManagementBundle`
* `LockBundle`, `SemaphoreBundle` and `RateLimiterBundle`
* `MailerBundle`, `MimeBundle` and `NotifierBundle`
* `MessengerBundle` and `SchedulerBundle`
* `ObjectMapperBundle`
* `ProcessBundle`
* `PropertyAccessBundle`, `PropertyInfoBundle` and `TypeInfoBundle`
* `SerializerBundle`
* `TranslationBundle`
* `UidBundle`
* `ValidationBundle`
* `WebLinkBundle`
* `WebhookBundle` and `RemoteEventBundle`
* `WorkflowBundle`

> **Note**: `MicroFrameworkBundle` is built on `ServicesBundle`, `ConsoleBundle` and `RouterBundle`:
> there's no need to add these ones.

The components without a bundle have to be set up manually, for example `symfony/form`,
`symfony/security-csrf` and `symfony/stopwatch`.

## Conclusion

A micro framework requires micro bundles. Most third party bundles might not be
compatible with `MicroFrameworkBundle` because of:

* their hard dependency on `FrameworkBundle` specific classes (`AbstractController`, `Console\Application`, etc)
* their tendency to try to solve 80% of most use cases, instead of following a "add what you need" philosophy

But with a bit of work they can be used.

Good bundle candidates would be ones that simply integrate a library into Symfony's
Dependency Injection Container, for example `symfony/monolog-bundle`.
