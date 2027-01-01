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
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle;
use Doctrine\ORM\EntityManagerInterface;
use Gnugat\MicroFrameworkBundle\Service\KernelApplication;
use Nelmio\CorsBundle\NelmioCorsBundle;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Bundle\MonologBundle\MonologBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Cache\CacheBundle;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\HttpFoundation\Request;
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
