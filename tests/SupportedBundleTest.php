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

use ApiPlatform\Symfony\Bundle\ApiPlatformBundle;
use BabDev\PagerfantaBundle\BabDevPagerfantaBundle;
use Cocur\Slugify\Bridge\Symfony\CocurSlugifyBundle;
use Gnugat\MicroFrameworkBundle\Service\KernelApplication;
use Gnugat\PommFoundationBundle\GnugatPommFoundationBundle;
use Gnugat\PommFoundationBundle\Service\ConnectionQueryManager;
use Knp\Bundle\GaufretteBundle\KnpGaufretteBundle;
use League\Flysystem\FilesystemOperator;
use League\FlysystemBundle\FlysystemBundle;
use League\Tactician\Bundle\TacticianBundle;
use Pagerfanta\Adapter\ArrayAdapter;
use Pagerfanta\Pagerfanta;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PommProject\Foundation\QueryManager\QueryManagerInterface;
use Sentry\SentryBundle\SentryBundle;
use Symfony\Bundle\DebugBundle\DebugBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Cache\CacheBundle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PropertyAccess\PropertyAccessBundle;
use Symfony\Component\PropertyInfo\PropertyInfoBundle;
use Symfony\Component\Serializer\SerializerBundle;
use Symfony\Component\Validator\ValidationBundle;
use Symfony\Component\VarDumper\VarDumper;
use tests\Gnugat\MicroFrameworkBundle\App\BundlesAppKernel;
use tests\Gnugat\MicroFrameworkBundle\App\Extra\Greet;
use tests\Gnugat\MicroFrameworkBundle\App\Extra\SentryEvents;

/**
 * Bundles from the table of `doc/04-compatibility.md`. The other ones are in:
 *
 * * `MonologBundleTest`, `SecurityBundleTest` and `TwigBundleTest`
 * * the `compatibility` directory, for the ones that require `symfony/framework-bundle`
 */
class SupportedBundleTest extends TemporaryAppTestCase
{
    #[Test]
    public function it_supports_debug_bundle(): void
    {
        $this->write('config/services.yaml', 'debug: ~');
        $kernel = new BundlesAppKernel($this->projectDir, true, [DebugBundle::class]);
        $kernel->boot();

        try {
            VarDumper::dump('dumped');
            $collector = $kernel->getContainer()->get('data_collector.dump');

            self::assertSame(1, $collector->getDumpsCount());
            $collector->reset();
        } finally {
            VarDumper::setHandler(null);
        }
    }

    #[Test]
    public function it_supports_flysystem_bundle(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            flysystem:
                storages:
                    default.storage:
                        adapter: local
                        options:
                            directory: '%kernel.project_dir%/storage'

            services:
                tested_storage:
                    alias: default.storage
                    public: true

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, false, [FlysystemBundle::class]);
        $kernel->boot();

        $storage = $kernel->getContainer()->get('tested_storage');
        self::assertInstanceOf(FilesystemOperator::class, $storage);
        $storage->write('file.txt', 'content');

        self::assertStringEqualsFile("{$this->projectDir}/storage/file.txt", 'content');
    }

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function it_supports_api_platform_bundle(bool $debug): void
    {
        $resources = __DIR__.'/App/ApiResource';
        $this->write('config/services.yaml', <<<YAML
            api_platform:
                mapping:
                    paths: ['{$resources}']
                # Their packages are installed for the other tests
                mercure: false
                messenger: false

            services:
                tests\Gnugat\MicroFrameworkBundle\App\ApiResource\BookProvider:
                    autoconfigure: true

            YAML);
        $this->write('config/routes.yaml', <<<'YAML'
            api_platform:
                resource: .
                type: api_platform
                prefix: /api

            YAML);

        $response = new BundlesAppKernel($this->projectDir, $debug, [
            ApiPlatformBundle::class,
            CacheBundle::class,
            PropertyAccessBundle::class,
            PropertyInfoBundle::class,
            SerializerBundle::class,
            ValidationBundle::class,
        ])->handle(Request::create('/api/books.jsonld'));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('"title":"First"', (string) $response->getContent());
    }

    #[Test]
    public function it_supports_gaufrette_bundle(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            knp_gaufrette:
                adapters:
                    default: { local: { directory: '%kernel.project_dir%/storage', create: true } }
                filesystems:
                    default: { adapter: default, alias: tested_storage }

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, false, [KnpGaufretteBundle::class]);
        $kernel->boot();

        $kernel->getContainer()->get('tested_storage')->write('file.txt', 'content');

        self::assertStringEqualsFile("{$this->projectDir}/storage/file.txt", 'content');
    }

    #[Test]
    public function it_supports_pagerfanta_bundle(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            parameters:
                kernel.secret: 'ThisIsNotSecret'

            services:
                tested_twig:
                    alias: twig
                    public: true
                tests\Gnugat\MicroFrameworkBundle\App\Extra\TwigController:
                    autoconfigure: true
                    autowire: true

            YAML);
        $this->write('templates/page.html.twig', "{{ pagerfanta(pager, { routeName: 'twig' }) }}");
        $kernel = new BundlesAppKernel($this->projectDir, false, [BabDevPagerfantaBundle::class, PropertyAccessBundle::class, TwigBundle::class]);
        $kernel->boot();
        $pager = new Pagerfanta(new ArrayAdapter(range(1, 30)));

        $page = $kernel->getContainer()->get('tested_twig')->render('page.html.twig', ['pager' => $pager]);

        self::assertStringContainsString('href="/twig?page=3"', $page);
    }

    #[Test]
    public function it_supports_slugify_bundle(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            services:
                tested_slugify:
                    alias: Cocur\Slugify\SlugifyInterface
                    public: true

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, false, [CocurSlugifyBundle::class]);
        $kernel->boot();

        self::assertSame('hello-world', $kernel->getContainer()->get('tested_slugify')->slugify('Hello World!'));
    }

    #[Test]
    public function it_supports_tactician_bundle(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            services:
                tested_bus:
                    alias: League\Tactician\CommandBus
                    public: true
                tests\Gnugat\MicroFrameworkBundle\App\Extra\GreetHandler:
                    tags: [{ name: tactician.handler, command: tests\Gnugat\MicroFrameworkBundle\App\Extra\Greet }]

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, false, [TacticianBundle::class]);
        $kernel->boot();

        self::assertSame('Hello World', $kernel->getContainer()->get('tested_bus')->handle(new Greet('World')));
    }

    #[Test]
    public function it_supports_pomm_foundation_bundle(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            parameters:
                database_host: localhost
                database_port: 5432
                database_name: test
                database_user: postgres
                database_password: ''

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, false, [GnugatPommFoundationBundle::class]);
        $kernel->boot();

        // The connection is only opened by the first query
        self::assertInstanceOf(ConnectionQueryManager::class, $kernel->getContainer()->get(QueryManagerInterface::class));
        self::assertCount(8, new KernelApplication($kernel)->all('gnugat-pomm-foundation:database'));
    }

    #[Test]
    public function it_supports_sentry_bundle(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            sentry:
                register_error_handler: false
                options:
                    before_send: tests\Gnugat\MicroFrameworkBundle\App\Extra\SentryEvents

            services:
                tests\Gnugat\MicroFrameworkBundle\App\Extra\SentryEvents:
                    public: true
                tests\Gnugat\MicroFrameworkBundle\App\Extra\FailingController:
                    autoconfigure: true

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, false, [SentryBundle::class]);

        self::assertSame(500, $kernel->handle(Request::create('/exception'))->getStatusCode());
        $events = $kernel->getContainer()->get(SentryEvents::class)->events;
        self::assertCount(1, $events);
        self::assertSame('Something private', $events[0]->getExceptions()[0]->getValue());
    }
}
