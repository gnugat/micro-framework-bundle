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

use Gnugat\MicroFrameworkBundle\Service\KernelApplication;
use Gnugat\PommFoundationBundle\GnugatPommFoundationBundle;
use Gnugat\PommFoundationBundle\Service\ConnectionQueryManager;
use League\Flysystem\FilesystemOperator;
use League\FlysystemBundle\FlysystemBundle;
use PHPUnit\Framework\Attributes\Test;
use PommProject\Foundation\QueryManager\QueryManagerInterface;
use Sentry\SentryBundle\SentryBundle;
use Symfony\Bundle\DebugBundle\DebugBundle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\VarDumper\VarDumper;
use tests\Gnugat\MicroFrameworkBundle\App\BundlesAppKernel;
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
