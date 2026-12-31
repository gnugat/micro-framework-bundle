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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Filesystem\Filesystem;
use tests\Gnugat\MicroFrameworkBundle\App\AppKernel;
use tests\Gnugat\MicroFrameworkBundle\App\CacheWarmer\RecordDirectoriesCacheWarmer;
use tests\Gnugat\MicroFrameworkBundle\App\TemporaryAppKernel;

class ConsoleTest extends TestCase
{
    private ApplicationTester $app;

    protected function setUp(): void
    {
        $kernel = new AppKernel('test', false);
        $application = new KernelApplication($kernel);
        $application->setAutoExit(false);
        $this->app = new ApplicationTester($application);
    }

    #[Test]
    public function it_runs_commands(): void
    {
        $input = [
            'say-hello',
            'name' => 'Igor',
        ];
        $statusCode = $this->app->run($input);

        self::assertSame(
            Command::SUCCESS,
            $statusCode,
            $this->app->getDisplay(),
        );
    }

    #[Test]
    #[DataProvider('invokableCommandNames')]
    public function it_runs_invokable_commands(string $commandName): void
    {
        $statusCode = $this->app->run([$commandName, 'name' => 'Igor']);

        self::assertSame(Command::SUCCESS, $statusCode, $this->app->getDisplay());
        self::assertSame("Hello Igor\n", $this->app->getDisplay(true));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invokableCommandNames(): iterable
    {
        yield 'name' => ['greet'];
        yield 'alias' => ['hi'];
    }

    #[Test]
    public function it_describes_invokable_commands(): void
    {
        $statusCode = $this->app->run(['help', 'command_name' => 'greet']);

        self::assertSame(Command::SUCCESS, $statusCode, $this->app->getDisplay());
        self::assertStringContainsString('Greets someone', $this->app->getDisplay());
        self::assertStringContainsString('Give it a name', $this->app->getDisplay());
    }

    #[Test]
    public function it_warms_up_the_router_cache(): void
    {
        $matcherCache = __DIR__.'/../var/cache/test/url_matching_routes.php';
        $generatorCache = __DIR__.'/../var/cache/test/url_generating_routes.php';
        @unlink($matcherCache);
        @unlink($generatorCache);

        $statusCode = $this->app->run(['cache:warmup']);

        self::assertSame(Command::SUCCESS, $statusCode, $this->app->getDisplay());
        self::assertFileExists($matcherCache);
        self::assertFileExists($generatorCache);
    }

    #[Test]
    public function it_gives_the_cache_and_build_directories_to_cache_warmers(): void
    {
        $kernel = new AppKernel('test', false);
        $application = new KernelApplication($kernel);
        $application->setAutoExit(false);
        $app = new ApplicationTester($application);

        $statusCode = $app->run(['cache:warmup']);

        self::assertSame(Command::SUCCESS, $statusCode, $app->getDisplay());
        $cacheWarmer = $kernel->getContainer()->get(RecordDirectoriesCacheWarmer::class);
        self::assertSame($kernel->getContainer()->getParameter('kernel.cache_dir'), $cacheWarmer->cacheDir);
        self::assertSame($kernel->getContainer()->getParameter('kernel.build_dir'), $cacheWarmer->buildDir);
    }

    #[Test]
    public function it_clears_the_cache_with_the_clearers_of_the_application(): void
    {
        $filesystem = new Filesystem();
        $projectDir = sys_get_temp_dir().'/'.uniqid('micro-framework-bundle-', true);
        $filesystem->dumpFile("{$projectDir}/config/services.yaml", <<<'YAML'
            services:
                tests\Gnugat\MicroFrameworkBundle\App\Extra\FileCacheClearer:
                    arguments: ['@file_cache_clearer.filesystem', '%kernel.project_dir%/cached-file']
                    tags:
                        - { name: kernel.cache_clearer, priority: -10 }
                # Created from its own file in the cache, because of the factory
                file_cache_clearer.filesystem:
                    class: Symfony\Component\Filesystem\Filesystem
                    factory: [tests\Gnugat\MicroFrameworkBundle\App\Extra\FileCacheClearer, createFilesystem]
                    public: true

            YAML);
        $filesystem->touch("{$projectDir}/cached-file");

        try {
            $application = new KernelApplication(new TemporaryAppKernel($projectDir, false));
            $application->setAutoExit(false);
            $app = new ApplicationTester($application);
            $statusCode = $app->run(['cache:clear', '--no-warmup' => true]);

            self::assertSame(Command::SUCCESS, $statusCode, $app->getDisplay());
            self::assertFileDoesNotExist("{$projectDir}/cached-file");
            self::assertDirectoryDoesNotExist("{$projectDir}/var/cache");
        } finally {
            $filesystem->remove($projectDir);
        }
    }

    #[Test]
    public function it_registers_commands_without_deprecations(): void
    {
        $deprecations = [];
        set_error_handler(static function (int $type, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_USER_DEPRECATED);

        try {
            $statusCode = $this->app->run(['list']);
        } finally {
            restore_error_handler();
        }

        self::assertSame(Command::SUCCESS, $statusCode, $this->app->getDisplay());
        self::assertStringContainsString('cache:warmup', $this->app->getDisplay());
        // It needs `debug:router`
        self::assertStringNotContainsString('router:match', $this->app->getDisplay());
        self::assertSame([], $deprecations);
    }

    #[Test]
    public function it_displays_the_environment(): void
    {
        $statusCode = $this->app->run(['list']);

        self::assertSame(Command::SUCCESS, $statusCode, $this->app->getDisplay());
        self::assertStringContainsString('(env: test, debug: false)', $this->app->getDisplay());
    }

    #[Test]
    public function it_displays_the_errors_from_the_configuration(): void
    {
        $filesystem = new Filesystem();
        $projectDir = sys_get_temp_dir().'/'.uniqid('micro-framework-bundle-', true);
        $filesystem->dumpFile("{$projectDir}/config/services.yaml", "services: [\n");

        try {
            $application = new KernelApplication(new TemporaryAppKernel($projectDir, false));
            $application->setAutoExit(false);
            $app = new ApplicationTester($application);
            $statusCode = $app->run(['list']);
        } finally {
            $filesystem->remove($projectDir);
        }

        self::assertSame(Command::FAILURE, $statusCode, $app->getDisplay());
        self::assertStringContainsString('services.yaml', $app->getDisplay());
    }

    #[Test]
    #[DataProvider('extraCommands')]
    public function it_runs_extra_commands(array $input, string $expectedDisplay): void
    {
        $filesystem = new Filesystem();
        $projectDir = sys_get_temp_dir().'/'.uniqid('micro-framework-bundle-', true);
        $filesystem->dumpFile("{$projectDir}/config/services.yaml", <<<'YAML'
            services:
                tests\Gnugat\MicroFrameworkBundle\App\Extra\CountCommands:
                    autoconfigure: true
                tests\Gnugat\MicroFrameworkBundle\App\Extra\PathCommand:
                    autoconfigure: true

            YAML);

        try {
            $application = new KernelApplication(new TemporaryAppKernel($projectDir, false));
            $application->setAutoExit(false);
            $app = new ApplicationTester($application);
            $statusCode = $app->run($input);
        } finally {
            $filesystem->remove($projectDir);
        }

        self::assertSame(Command::SUCCESS, $statusCode, $app->getDisplay());
        self::assertSame($expectedDisplay, $app->getDisplay(true));
    }

    /**
     * @return iterable<string, array{array<string>, string}>
     */
    public static function extraCommands(): iterable
    {
        yield 'first method' => [['count:up', 'number' => '41'], "42\n"];
        yield 'second method' => [['count:down', 'number' => '41'], "40\n"];
        yield 'SymfonyStyle and service arguments' => [['path', 'path' => '/tmp'], "absolute\n"];
    }
}
