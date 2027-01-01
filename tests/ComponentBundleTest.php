<?php

declare(strict_types=1);

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace tests\Gnugat\MicroFrameworkBundle;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\MonologBundle\MonologBundle;
use Symfony\Component\Asset\AssetBundle;
use Symfony\Component\Asset\Packages;
use Symfony\Component\AssetMapper\AssetMapperBundle;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\Cache\CacheBundle;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerBundle;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HttpClient\HttpClientBundle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\JsonPath\JsonPathBundle;
use Symfony\Component\JsonPath\JsonPathCrawlerInterface;
use Symfony\Component\JsonSchema\JsonSchemaBundle;
use Symfony\Component\JsonStreamer\JsonStreamerBundle;
use Symfony\Component\JsonStreamer\StreamWriterInterface;
use Symfony\Component\KeyManagement\KeyManagementBundle;
use Symfony\Component\Lock\LockBundle;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Mailer\MailerBundle;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\MessengerBundle;
use Symfony\Component\Mime\MimeBundle;
use Symfony\Component\Mime\MimeTypesInterface;
use Symfony\Component\Notifier\NotifierBundle;
use Symfony\Component\Notifier\NotifierInterface;
use Symfony\Component\ObjectMapper\ObjectMapperBundle;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Process\ProcessBundle;
use Symfony\Component\PropertyAccess\PropertyAccessBundle;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\PropertyInfo\PropertyInfoBundle;
use Symfony\Component\PropertyInfo\PropertyInfoExtractorInterface;
use Symfony\Component\RateLimiter\RateLimiterBundle;
use Symfony\Component\RemoteEvent\RemoteEventBundle;
use Symfony\Component\Scheduler\SchedulerBundle;
use Symfony\Component\Semaphore\SemaphoreBundle;
use Symfony\Component\Serializer\SerializerBundle;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Translation\TranslationBundle;
use Symfony\Component\TypeInfo\TypeInfoBundle;
use Symfony\Component\TypeInfo\TypeResolver\TypeResolverInterface;
use Symfony\Component\Uid\Factory\UuidFactory;
use Symfony\Component\Uid\UidBundle;
use Symfony\Component\Validator\ValidationBundle;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Webhook\WebhookBundle;
use Symfony\Component\WebLink\HttpHeaderSerializer;
use Symfony\Component\WebLink\WebLinkBundle;
use Symfony\Component\Workflow\Registry;
use Symfony\Component\Workflow\WorkflowBundle;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use tests\Gnugat\MicroFrameworkBundle\App\BundlesAppKernel;

/**
 * The bundles listed in the "Symfony components" section of `doc/04-compatibility.md`.
 */
class ComponentBundleTest extends TemporaryAppTestCase
{
    /**
     * @param list<class-string> $bundles
     */
    #[Test]
    #[DataProvider('provideBundles')]
    public function it_can_be_used_with_the_bundles_of_symfony_components(array $bundles, string $service, string $configuration = ''): void
    {
        $this->write('config/services.yaml', <<<YAML
            {$configuration}

            services:
                tested_service:
                    alias: {$service}
                    public: true

            YAML);

        foreach ([true, false] as $debug) {
            $kernel = new BundlesAppKernel($this->projectDir, $debug, $bundles);
            $kernel->boot();
            $testedService = $kernel->getContainer()->get('tested_service');

            self::assertIsObject($testedService);
            if (str_contains($service, '\\')) {
                self::assertInstanceOf($service, $testedService);
            }
        }
    }

    /**
     * @return iterable<string, array{0: list<class-string>, 1: string, 2?: string}>
     */
    public static function provideBundles(): iterable
    {
        yield 'Asset' => [[AssetBundle::class], Packages::class];
        yield 'AssetMapper' => [[MonologBundle::class, AssetMapperBundle::class], AssetMapperInterface::class];
        yield 'Cache' => [[CacheBundle::class], CacheInterface::class];
        yield 'HtmlSanitizer' => [[HtmlSanitizerBundle::class], HtmlSanitizerInterface::class];
        yield 'HttpClient' => [[HttpClientBundle::class], HttpClientInterface::class];
        yield 'JsonPath' => [[JsonPathBundle::class], JsonPathCrawlerInterface::class];
        yield 'JsonSchema' => [[JsonSchemaBundle::class], 'json_schema.generator'];
        yield 'JsonStreamer' => [[JsonStreamerBundle::class], StreamWriterInterface::class];
        yield 'KeyManagement' => [[KeyManagementBundle::class], 'key_management.factory'];
        yield 'Lock' => [[LockBundle::class], LockFactory::class];
        yield 'Mailer' => [[MailerBundle::class], MailerInterface::class, "mailer: { dsn: 'null://null' }"];
        yield 'Messenger' => [[MessengerBundle::class], MessageBusInterface::class];
        yield 'Mime' => [[MimeBundle::class], MimeTypesInterface::class];
        yield 'Notifier' => [[NotifierBundle::class], NotifierInterface::class];
        yield 'ObjectMapper' => [[ObjectMapperBundle::class], ObjectMapperInterface::class];
        yield 'Process' => [[ProcessBundle::class], 'process.messenger.process_message_handler'];
        yield 'PropertyAccess' => [[PropertyAccessBundle::class], PropertyAccessorInterface::class];
        yield 'PropertyInfo' => [[PropertyInfoBundle::class], PropertyInfoExtractorInterface::class];
        yield 'RateLimiter' => [[CacheBundle::class, RateLimiterBundle::class], 'limiter.login', "rate_limiter: { login: { policy: fixed_window, limit: 5, interval: '1 minute' } }"];
        yield 'RemoteEvent' => [[MessengerBundle::class, RemoteEventBundle::class], 'remote_event.messenger.handler'];
        yield 'Scheduler' => [[MessengerBundle::class, SchedulerBundle::class], 'scheduler.messenger_transport_factory'];
        yield 'Semaphore' => [[SemaphoreBundle::class], 'serializer.normalizer.semaphore_key'];
        yield 'Serializer' => [[SerializerBundle::class], SerializerInterface::class];
        yield 'Translation' => [[TranslationBundle::class], TranslatorInterface::class];
        yield 'TypeInfo' => [[TypeInfoBundle::class], TypeResolverInterface::class];
        yield 'Uid' => [[UidBundle::class], UuidFactory::class];
        yield 'Validator' => [[ValidationBundle::class], ValidatorInterface::class];
        yield 'WebLink' => [[WebLinkBundle::class], HttpHeaderSerializer::class];
        yield 'Webhook' => [[MessengerBundle::class, RemoteEventBundle::class, SerializerBundle::class, WebhookBundle::class], 'webhook.controller'];
        yield 'Workflow' => [[WorkflowBundle::class], Registry::class];
    }

    #[Test]
    public function it_can_be_used_to_receive_webhooks(): void
    {
        $this->write('config/services.yaml', '');
        $this->write('config/routes.yaml', <<<'YAML'
            webhook:
                path: /webhook/{type}
                controller: webhook.controller::handle
                requirements: { type: .+ }

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, false, [MessengerBundle::class, RemoteEventBundle::class, SerializerBundle::class, WebhookBundle::class]);

        $response = $kernel->handle(Request::create('/webhook/unknown', 'POST'));

        self::assertSame('No webhook parser found for the type given in the URL.', $response->getContent());
    }

    #[Test]
    public function it_is_tested_without_framework_bundle(): void
    {
        self::assertFalse(class_exists(FrameworkBundle::class));
    }

    #[Test]
    public function it_ignores_the_cache_warmers_removed_because_of_a_missing_service(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            services:
                tests\Gnugat\MicroFrameworkBundle\App\CacheWarmer\RecordDirectoriesCacheWarmer:
                    tags:
                        - kernel.cache_warmer
                        - { name: container.remove_if_missing, service: missing }

            YAML);

        self::assertSame(404, $this->get('/')->getStatusCode());
    }
}
