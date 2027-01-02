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
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Tester\ApplicationTester;
use tests\Gnugat\MicroFrameworkBundle\App\MinimalAppKernel;

class BuildDirectoryTest extends TemporaryAppTestCase
{
    private string $buildDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->write('config/services.yaml', <<<'YAML'
            services:
                tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController:
                    autoconfigure: true

            YAML);
        $this->buildDir = "{$this->projectDir}/var/build";
    }

    #[Test]
    public function it_caches_routes_in_the_build_directory(): void
    {
        $this->runCommand('cache:warmup');

        self::assertFileExists("{$this->buildDir}/url_matching_routes.php");
        self::assertFileExists("{$this->buildDir}/url_generating_routes.php");
        self::assertFileDoesNotExist("{$this->projectDir}/var/cache/url_matching_routes.php");
    }

    #[Test]
    public function it_clears_the_build_directory(): void
    {
        $this->runCommand('cache:warmup');

        $this->runCommand('cache:clear', ['--no-warmup' => true]);

        self::assertDirectoryDoesNotExist($this->buildDir);
        self::assertDirectoryDoesNotExist("{$this->projectDir}/var/cache");
    }

    #[Test]
    public function it_warms_up_the_cache_with_the_current_configuration_after_clearing_it(): void
    {
        $this->runCommand('cache:warmup');
        self::assertStringNotContainsString('/new-route', $this->getCachedRoutes());

        $this->write('config/routes.yaml', "new:\n    path: /new-route\n    controller: '%new_controller%'\n");
        $this->write('config/services.yaml', "parameters:\n    new_controller: NewController\n");
        $this->runCommand('cache:clear');

        self::assertStringContainsString('/new-route', $this->getCachedRoutes());
        self::assertStringContainsString('NewController', $this->getCachedRoutes());
    }

    #[Test]
    public function it_preloads_the_classes_from_the_cache_warmers(): void
    {
        $this->runCommand('cache:clear');

        $preloadFiles = glob("{$this->buildDir}/*.preload.php");
        self::assertCount(1, $preloadFiles);
        self::assertStringContainsString('CompiledUrlGenerator', $this->filesystem->readFile($preloadFiles[0]));
    }

    private function getCachedRoutes(): string
    {
        return $this->filesystem->readFile("{$this->buildDir}/url_matching_routes.php");
    }

    /**
     * @param array<string, bool> $options
     */
    private function runCommand(string $command, array $options = []): void
    {
        $application = new KernelApplication(new MinimalAppKernel($this->projectDir, false, $this->buildDir));
        $application->setAutoExit(false);
        $applicationTester = new ApplicationTester($application);
        self::assertSame(0, $applicationTester->run(['command' => $command] + $options), $applicationTester->getDisplay());
    }
}
