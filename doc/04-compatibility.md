# Compatibility

`MicroFrameworkBundle` has a highly opinionated take on third party bundles: it expects them to be "micro bundles".
This would typically be bundles registering a third party library's services into the Dependency Injection Container.

Bigger bundles can be compatible too. The following bundles, big and small, are tested with Symfony 8.2:

| Bundle                                | Compatible                                                |
|---------------------------------------|-----------------------------------------------------------|
| `symfony/monolog-bundle`              | yes                                                       |
| `gnugat/pomm-foundation-bundle`       | yes                                                       |
| `symfony/debug-bundle`                | yes                                                       |
| `symfony/twig-bundle`                 | yes                                                       |
| `twig/extra-bundle`                   | yes                                                       |
| `league/flysystem-bundle`             | yes                                                       |
| `sentry/sentry-symfony`               | yes                                                       |
| `nelmio/cors-bundle`                  | yes                                                       |
| `symfony/maker-bundle`                | yes, but its controllers use `AbstractController`         |
| `symfony/security-bundle`             | yes, but [only with stateless firewalls](#securitybundle) |
| `doctrine/doctrine-bundle`            | yes, but [it needs CacheBundle](#doctrinebundle)          |
| `doctrine/doctrine-migrations-bundle` | yes, but [it needs CacheBundle](#doctrinebundle)          |

## Bundles that require FrameworkBundle

Some bundles require `symfony/framework-bundle`, even when they only use a few components.
Symfony Flex then registers it, next to `MicroFrameworkBundle`. To fix it:

1. install the bundle with `composer require --no-scripts`
2. remove `FrameworkBundle` from `config/bundles.php`
3. delete its configuration: `rm config/packages/framework.yaml config/routes/framework.yaml`

`symfony/framework-bundle` is still in `vendor`, but it isn't used.

### DoctrineBundle

`doctrine/doctrine-bundle` isn't needed to use [Doctrine DBAL](02-performance.md#database), but it can be used for the ORM:

```console
composer require --no-scripts doctrine/doctrine-bundle doctrine/orm symfony/monolog-bundle
rm config/packages/framework.yaml config/routes/framework.yaml
```

> **Note**: DoctrineBundle needs a logger when debugging, here the one from `symfony/monolog-bundle`.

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

## SecurityBundle

`symfony/security-bundle` can be used with stateless firewalls (e.g. `http_basic` and `access_token`),
`access_control` and `#[IsGranted]`:

```console
composer require --no-scripts symfony/security-bundle
rm config/packages/csrf_protection.yaml
```

> **Note**: `config/packages/csrf_protection.yaml` is created by Symfony Flex, but it needs `FrameworkBundle`.

Then add `stateless: true` to the firewall in `config/packages/security.yaml`.

Form login, sessions and CSRF tokens need more configuration, as `MicroFrameworkBundle` doesn't provide any for sessions.

## Symfony components

Since Symfony 8.2, the components have their own bundle, with their configuration and services.
To use one of them, for example the Lock component:

1. install it: `composer require --no-scripts symfony/lock`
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
* `LockBundle`, `SemaphoreBundle`, and `RateLimiterBundle` (it needs `CacheBundle`)
* `MailerBundle`, `MimeBundle` and `NotifierBundle`
* `MessengerBundle`, and `SchedulerBundle` (it needs `MessengerBundle`)
* `ObjectMapperBundle`
* `ProcessBundle`
* `PropertyAccessBundle`, `PropertyInfoBundle` and `TypeInfoBundle`
* `SerializerBundle` and `ValidationBundle` (they need `symfony/cache`)
* `TranslationBundle`
* `UidBundle`
* `WebLinkBundle`
* `RemoteEventBundle` (it needs `MessengerBundle`)
* `WebhookBundle` (it needs `RemoteEventBundle`, `MessengerBundle` and `SerializerBundle`)
* `WorkflowBundle`

> **Note**: `config/routes/webhook.yaml` is created by Symfony Flex, but it needs `FrameworkBundle`. Replace it with:
>
> ```yaml
> webhook:
>     path: /webhook/{type}
>     controller: webhook.controller::handle
>     requirements: { type: .+ }
> ```

`MicroFrameworkBundle` is built on `ServicesBundle`, `ConsoleBundle` and `RouterBundle`: there's no need to add these ones.

The components without a bundle have to be set up manually, for example `symfony/form`,
`symfony/security-csrf` and `symfony/stopwatch`.

## Creating a bundle

Only require the components that the bundle uses, instead of `symfony/framework-bundle`.
With `MicroFrameworkBundle`, it can rely on autoconfiguration and autowiring:

<details markdown="1">
<summary>Autoconfiguration</summary>

Services with these interfaces, parent classes and attributes are automatically tagged, when `autoconfigure` is enabled:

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

Anything else (e.g. message handlers, validators or normalizers) needs the [bundle of the component](#symfony-components),
or to be tagged manually.

</details>

<details markdown="1">
<summary>Autowiring</summary>

These services can be autowired, by using their type:

* clock: `ClockInterface` (from the Clock component and PSR-20), when `symfony/clock` is installed
  (and isn't a development dependency)
* config: `FileLocator` (from the DependencyInjection component)
* dependency injection: `ContainerBagInterface`, `ParameterBagInterface`, `ReverseContainer` and `ServicesResetterInterface`
* event dispatcher: `EventDispatcherInterface` (from the Symfony Contracts and PSR-14),
  and `ListenerIntrospectionInterface`
* filesystem: `Filesystem`
* HTTP foundation: `RequestStack` and `UrlHelper`
* HTTP kernel: `HttpKernelInterface` and `KernelInterface`
* routing: `RouterInterface`, `UrlGeneratorInterface`, `UrlMatcherInterface`, `RequestContext` and `RequestContextAwareInterface`

</details>
