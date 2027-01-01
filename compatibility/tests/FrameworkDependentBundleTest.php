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

namespace tests\Gnugat\MicroFrameworkBundle\Compatibility;

use Composer\Autoload\ClassLoader;
use DAMA\DoctrineTestBundle\DAMADoctrineTestBundle;
use DAMA\DoctrineTestBundle\Doctrine\DBAL\StaticDriver;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Doctrine\Bundle\FixturesBundle\DoctrineFixturesBundle;
use Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use FOS\JsRoutingBundle\FOSJsRoutingBundle;
use FOS\RestBundle\FOSRestBundle;
use FOS\RestBundle\View\View;
use Gnugat\MicroFrameworkBundle\Service\KernelApplication;
use JMS\SerializerBundle\JMSSerializerBundle;
use Knp\Bundle\SnappyBundle\KnpSnappyBundle;
use Nelmio\ApiDocBundle\NelmioApiDocBundle;
use Nelmio\CorsBundle\NelmioCorsBundle;
use OldSound\RabbitMqBundle\OldSoundRabbitMqBundle;
use OldSound\RabbitMqBundle\RabbitMq\ProducerInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Predis\ClientInterface;
use Snc\RedisBundle\SncRedisBundle;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Bundle\MonologBundle\MonologBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Cache\CacheBundle;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PropertyInfo\PropertyInfoBundle;
use Symfony\Component\Serializer\SerializerBundle;
use tests\Gnugat\MicroFrameworkBundle\App\BundlesAppKernel;
use tests\Gnugat\MicroFrameworkBundle\TemporaryAppTestCase;
use Twig\Extra\TwigExtraBundle\TwigExtraBundle;

/**
 * The bundles from the table of `doc/04-compatibility.md` that require `symfony/framework-bundle`.
 */
class FrameworkDependentBundleTest extends TemporaryAppTestCase
{
    private const string DOCTRINE = <<<'YAML'
        doctrine:
            dbal:
                url: 'sqlite:///%kernel.project_dir%/posts.db'
            orm:
                mappings:
                    Compatibility:
                        type: attribute
                        dir: '%env(ENTITY_DIR)%'
                        prefix: tests\Gnugat\MicroFrameworkBundle\Compatibility

        YAML;

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function it_supports_doctrine_bundle(bool $debug): void
    {
        $this->write('config/services.yaml', str_replace('%env(ENTITY_DIR)%', __DIR__, self::DOCTRINE).<<<'YAML'
                    query_cache_driver: { pool: doctrine.system_cache_pool }

            cache:
                pools:
                    doctrine.system_cache_pool: { adapter: cache.system }

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, $debug, [CacheBundle::class, DoctrineBundle::class, MonologBundle::class]);

        $this->execute($kernel, ['command' => 'doctrine:schema:create']);
        $entityManager = $kernel->getContainer()->get('doctrine')->getManager();
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->persist(new Post('First'));
        $entityManager->flush();
        $entityManager->clear();

        self::assertSame('First', $entityManager->getRepository(Post::class)->findOneBy([])?->title);
    }

    #[Test]
    public function it_supports_doctrine_migrations_bundle(): void
    {
        $this->write('config/services.yaml', str_replace('%env(ENTITY_DIR)%', __DIR__, self::DOCTRINE).<<<'YAML'

            doctrine_migrations:
                migrations_paths:
                    App\Migrations: '%kernel.project_dir%/migrations'

            YAML);
        $bundles = [CacheBundle::class, DoctrineBundle::class, DoctrineMigrationsBundle::class, MonologBundle::class];
        $this->filesystem->mkdir("{$this->projectDir}/migrations");

        $this->execute(new BundlesAppKernel($this->projectDir, false, $bundles), ['command' => 'doctrine:migrations:diff']);
        $kernel = new BundlesAppKernel($this->projectDir, false, $bundles);
        $this->execute($kernel, ['command' => 'doctrine:migrations:migrate']);

        self::assertTrue($kernel->getContainer()->get('doctrine')->getConnection()->createSchemaManager()->tablesExist(['Post']));
    }

    #[Test]
    public function it_supports_doctrine_fixtures_bundle(): void
    {
        $this->write('config/services.yaml', str_replace('%env(ENTITY_DIR)%', __DIR__, self::DOCTRINE).<<<'YAML'

            services:
                tests\Gnugat\MicroFrameworkBundle\Compatibility\PostFixtures:
                    autoconfigure: true

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, false, [CacheBundle::class, DoctrineBundle::class, DoctrineFixturesBundle::class]);

        $this->execute($kernel, ['command' => 'doctrine:schema:create']);
        $this->execute($kernel, ['command' => 'doctrine:fixtures:load']);

        $titles = $kernel->getContainer()->get('doctrine')->getConnection()->fetchFirstColumn('SELECT title FROM Post');
        self::assertSame(['From the fixtures'], $titles);
    }

    #[Test]
    public function it_supports_dama_doctrine_test_bundle(): void
    {
        $this->write('config/services.yaml', str_replace('%env(ENTITY_DIR)%', __DIR__, self::DOCTRINE));
        $connect = function (): Connection {
            $kernel = new BundlesAppKernel($this->projectDir, false, [CacheBundle::class, DAMADoctrineTestBundle::class, DoctrineBundle::class]);
            $kernel->boot();

            return $kernel->getContainer()->get('doctrine')->getConnection();
        };
        $connect()->executeStatement('CREATE TABLE visit (id INTEGER)');

        StaticDriver::setKeepStaticConnections(true);
        try {
            StaticDriver::beginTransaction();
            $connect()->executeStatement('INSERT INTO visit VALUES (1)');
            self::assertSame(1, $connect()->fetchOne('SELECT COUNT(*) FROM visit'));
            StaticDriver::rollBack();
        } finally {
            StaticDriver::setKeepStaticConnections(false);
        }

        self::assertSame(0, $connect()->fetchOne('SELECT COUNT(*) FROM visit'));
    }

    #[Test]
    public function it_supports_js_routing_bundle(): void
    {
        $this->write('config/services.yaml', '');
        $this->write('config/routes.yaml', "exposed:\n    path: /exposed\n    options: { expose: true }\n");
        $this->filesystem->mkdir("{$this->projectDir}/public/js");

        $this->execute(new BundlesAppKernel($this->projectDir, false, [FOSJsRoutingBundle::class]), ['command' => 'fos:js-routing:dump', '--format' => 'json']);

        self::assertStringContainsString('"exposed"', (string) file_get_contents("{$this->projectDir}/public/js/fos_js_routes.json"));
    }

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function it_supports_jms_serializer_bundle(bool $debug): void
    {
        // Used when debugging, as `doctrine/doctrine-migrations-bundle` installs `symfony/stopwatch`
        $this->write('config/services.yaml', <<<'YAML'
            services:
                debug.stopwatch:
                    class: Symfony\Component\Stopwatch\Stopwatch

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, $debug, [JMSSerializerBundle::class]);
        $kernel->boot();

        self::assertSame('{"title":"First"}', $kernel->getContainer()->get('jms_serializer')->serialize(['title' => 'First'], 'json'));
    }

    #[Test]
    #[TestWith([false, JMSSerializerBundle::class])]
    #[TestWith([true, SerializerBundle::class])]
    public function it_supports_rest_bundle(bool $debug, string $serializerBundle): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            fos_rest:
                view: true

            services:
                tested_view_handler:
                    alias: fos_rest.view_handler
                    public: true

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, $debug, [FOSRestBundle::class, $serializerBundle]);
        $kernel->boot();

        $response = $kernel->getContainer()->get('tested_view_handler')->handle(new View(['title' => 'First'])->setFormat('json'), new Request());

        self::assertSame('{"title":"First"}', $response->getContent());
    }

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function it_supports_snappy_bundle(bool $debug): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            knp_snappy:
                pdf: { binary: '%kernel.project_dir%/wkhtmltopdf' }

            services:
                tested_pdf:
                    alias: knp_snappy.pdf
                    public: true

            YAML);
        // Writes in the last argument, which is the path of the PDF
        $this->write('wkhtmltopdf', "#!/bin/sh\nfor output; do true; done\nprintf PDF > \"\$output\"\n");
        $this->filesystem->chmod("{$this->projectDir}/wkhtmltopdf", 0o755);
        $kernel = new BundlesAppKernel($this->projectDir, $debug, [KnpSnappyBundle::class, MonologBundle::class]);
        $kernel->boot();

        self::assertSame('PDF', $kernel->getContainer()->get('tested_pdf')->getOutputFromHtml('<p>Hello</p>'));
    }

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function it_supports_redis_bundle(bool $debug): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            snc_redis:
                clients:
                    default: { type: predis, alias: default, dsn: 'redis://localhost' }

            services:
                tested_redis:
                    alias: snc_redis.default
                    public: true

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, $debug, [SncRedisBundle::class]);
        $kernel->boot();

        // It only connects when sending a command
        self::assertInstanceOf(ClientInterface::class, $kernel->getContainer()->get('tested_redis'));
    }

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function it_supports_rabbit_mq_bundle(bool $debug): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            old_sound_rabbit_mq:
                connections:
                    default: { host: localhost, lazy: true }
                producers:
                    default: { connection: default, exchange_options: { name: tested, type: direct } }

            services:
                tested_producer:
                    alias: old_sound_rabbit_mq.default_producer
                    public: true

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, $debug, [OldSoundRabbitMqBundle::class]);
        $kernel->boot();

        // It only connects when publishing a message
        self::assertInstanceOf(ProducerInterface::class, $kernel->getContainer()->get('tested_producer'));
    }

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function it_supports_api_doc_bundle(bool $debug): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            nelmio_api_doc: ~

            services:
                argument_metadata_factory:
                    class: Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadataFactory
                tests\Gnugat\MicroFrameworkBundle\App\Extra\RouterController:
                    autoconfigure: true
                    autowire: true

            YAML);
        $this->write('config/routes.yaml', <<<'YAML'
            controllers:
                resource: routing.controllers
            api_doc:
                path: /api/doc.json
                controller: nelmio_api_doc.controller.swagger

            YAML);

        $response = new BundlesAppKernel($this->projectDir, $debug, [MonologBundle::class, NelmioApiDocBundle::class, PropertyInfoBundle::class])->handle(Request::create('/api/doc.json'));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('"openapi"', (string) $response->getContent());
    }

    #[Test]
    public function it_supports_cors_bundle(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            nelmio_cors:
                paths:
                    ^/: { allow_origin: ['https://example.com'] }

            services:
                tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController:
                    autoconfigure: true

            YAML);
        $kernel = new BundlesAppKernel($this->projectDir, false, [NelmioCorsBundle::class]);
        $request = Request::create('/missing', server: ['HTTP_ORIGIN' => 'https://example.com']);

        $response = $kernel->handle($request);

        self::assertSame('https://example.com', $response->headers->get('Access-Control-Allow-Origin'));
    }

    #[Test]
    public function it_supports_maker_bundle(): void
    {
        $this->write('config/services.yaml', 'maker: ~');
        $classLoader = new ClassLoader();
        $classLoader->addPsr4('App\\', "{$this->projectDir}/src");
        $classLoader->register(prepend: true);

        try {
            $this->execute(new BundlesAppKernel($this->projectDir, true, [MakerBundle::class]), ['command' => 'make:command', 'name' => 'app:greet']);
        } finally {
            $classLoader->unregister();
        }

        self::assertFileExists("{$this->projectDir}/src/Command/GreetCommand.php");
    }

    #[Test]
    public function it_supports_twig_extra_bundle(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            services:
                tested_twig:
                    alias: twig
                    public: true

            YAML);
        $this->write('templates/page.html.twig', "{{ 'twig'|u.title }}");
        $kernel = new BundlesAppKernel($this->projectDir, false, [TwigBundle::class, TwigExtraBundle::class]);
        $kernel->boot();

        self::assertSame('Twig', $kernel->getContainer()->get('tested_twig')->render('page.html.twig'));
    }

    private function execute(BundlesAppKernel $kernel, array $input): void
    {
        $application = new KernelApplication($kernel);
        $application->setAutoExit(false);
        $tester = new ApplicationTester($application);

        self::assertSame(0, $tester->run($input, ['interactive' => false]), $tester->getDisplay());
    }
}
