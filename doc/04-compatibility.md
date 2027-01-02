# Compatibility

`MicroFrameworkBundle` has a highly opinionated take on third party bundles: it expects them to be "micro bundles".
This would typically be bundles registering a third party library's services into the Dependency Injection Container.

Bigger bundles can be compatible too. The following bundles, big and small, are tested with Symfony 8.2:

| Bundle                              | Compatible                                                                                     |
|-------------------------------------|------------------------------------------------------------------------------------------------|
| `symfony/*-bundle`                  | yes, but not [`symfony/web-profiler-bundle`](05-incompatibility.md#bundles)                    |
| `symfony/*` components              | yes, [with their own bundle](#symfony-components) (e.g. CacheBundle)                           |
| `symfony/maker-bundle`              | yes, but its controllers use [`AbstractController`](05-incompatibility.md)                     |
| `symfony/security-bundle`           | yes, but [only with stateless firewalls](#securitybundle)                                      |
| `symfony/webpack-encore-bundle`     | yes, but it needs AssetBundle and CacheBundle                                                  |
| `twig/extra-bundle`                 | yes                                                                                            |
| `doctrine/*-bundle`                 | yes, but [it needs CacheBundle](#doctrinebundle), and a logger when debugging                  |
| `dama/doctrine-test-bundle`         | yes                                                                                            |
| `api-platform/symfony`              | yes, but [it needs 5 other bundles](#api-platform)                                             |
| `babdev/pagerfanta-bundle`          | yes, but [it needs a parameter](#services-from-frameworkbundle) and PropertyAccessBundle       |
| `cocur/slugify`                     | yes                                                                                            |
| `friendsofsymfony/jsrouting-bundle` | yes                                                                                            |
| `friendsofsymfony/rest-bundle`      | yes, but it needs SerializerBundle or JMSSerializerBundle                                      |
| `jms/serializer-bundle`             | yes, but [it can need a service](#services-from-frameworkbundle) when debugging                |
| `knplabs/knp-gaufrette-bundle`      | yes                                                                                            |
| `knplabs/knp-snappy-bundle`         | yes, but it needs a logger                                                                     |
| `league/flysystem-bundle`           | yes                                                                                            |
| `league/tactician-bundle`           | yes                                                                                            |
| `nelmio/api-doc-bundle`             | yes, but [it needs a service](#services-from-frameworkbundle), PropertyInfoBundle and a logger |
| `nelmio/cors-bundle`                | yes                                                                                            |
| `php-amqplib/rabbitmq-bundle`       | yes                                                                                            |
| `sentry/sentry-symfony`             | yes                                                                                            |
| `snc/redis-bundle`                  | yes                                                                                            |
| `gnugat/pomm-foundation-bundle`     | yes                                                                                            |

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

## SecurityBundle

`symfony/security-bundle` can be used with stateless firewalls (e.g. `http_basic` and `access_token`),
`access_control` and `#[IsGranted]`:

```console
composer require --no-scripts symfony/security-bundle
rm config/packages/csrf_protection.yaml
```

> **Note**: `config/packages/csrf_protection.yaml` is created by Symfony Flex, but it needs `FrameworkBundle`.

Then add `stateless: true` to the firewall in `config/packages/security.yaml`.

Form login, sessions and CSRF tokens (e.g. `#[IsCsrfTokenValid]`) need more configuration,
as `MicroFrameworkBundle` doesn't provide any for sessions.

## Bundles that require FrameworkBundle

Some bundles require `symfony/framework-bundle`, even when they only use a few components.
Symfony Flex then registers it, next to `MicroFrameworkBundle`. To fix it:

1. install the bundle with `composer require --no-scripts`
2. remove `FrameworkBundle` from `config/bundles.php`
3. delete its configuration: `rm config/packages/framework.yaml config/routes/framework.yaml`

`symfony/framework-bundle` is still in `vendor`, but it isn't used.

### DoctrineBundle

`doctrine/doctrine-bundle` isn't needed to use [Doctrine DBAL](02-performance.md#database), but it can be used for the ORM.
Follow the steps above, with this command for the first one:

```console
composer require --no-scripts doctrine/doctrine-bundle doctrine/orm symfony/monolog-bundle
```

> **Note**: DoctrineBundle needs a logger when debugging, here the one from `symfony/monolog-bundle`.

Then add `CacheBundle` in `config/bundles.php`:

```php
<?php

return [
    Gnugat\MicroFrameworkBundle\GnugatMicroFrameworkBundle::class => ['all' => true],
    Symfony\Component\Cache\CacheBundle::class => ['all' => true],
    Doctrine\Bundle\DoctrineBundle\DoctrineBundle::class => ['all' => true],
    Symfony\Bundle\MonologBundle\MonologBundle::class => ['all' => true],
];
```

> **Note**: `CacheBundle` is only needed in production: in the `when@prod` section of `config/packages/doctrine.yaml`,
> Symfony Flex configures a cache for the queries and their results.

### Services from FrameworkBundle

Some bundles use services and parameters which are only defined by `FrameworkBundle`.
Add the ones they need in `config/services.yaml`:

```yaml
parameters:
    # babdev/pagerfanta-bundle
    kernel.secret: '%env(APP_SECRET)%'

services:
    # nelmio/api-doc-bundle
    argument_metadata_factory:
        class: Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadataFactory

    # jms/serializer-bundle: when debugging, if `symfony/stopwatch` is installed
    debug.stopwatch:
        class: Symfony\Component\Stopwatch\Stopwatch
```

`APP_SECRET` is an environment variable, which has to be added in `.env`.

## API Platform

`api-platform/symfony` needs the bundles of five [Symfony components](#symfony-components):

```console
composer require --no-scripts api-platform/symfony symfony/cache symfony/validator
```

Then edit `config/bundles.php`:

```php
<?php

return [
    Gnugat\MicroFrameworkBundle\GnugatMicroFrameworkBundle::class => ['all' => true],
    Symfony\Component\Cache\CacheBundle::class => ['all' => true],
    Symfony\Component\PropertyAccess\PropertyAccessBundle::class => ['all' => true],
    Symfony\Component\PropertyInfo\PropertyInfoBundle::class => ['all' => true],
    Symfony\Component\Serializer\SerializerBundle::class => ['all' => true],
    Symfony\Component\Validator\ValidationBundle::class => ['all' => true],
    ApiPlatform\Symfony\Bundle\ApiPlatformBundle::class => ['all' => true],
];
```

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
