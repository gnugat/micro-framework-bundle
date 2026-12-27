<?php

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace tests\Gnugat\MicroFrameworkBundle;

use Gnugat\MicroFrameworkBundle\Console\ExitCode;
use Gnugat\MicroFrameworkBundle\Service\KernelApplication;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\ApplicationTester;
use tests\Gnugat\MicroFrameworkBundle\App\AppKernel;
use tests\Gnugat\MicroFrameworkBundle\App\BrokenAppKernel;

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

    /**
     * @test
     */
    public function it_runs_commands(): void
    {
        $input = [
            'say-hello',
            'name' => 'Igor',
        ];

        $statusCode = $this->app->run($input);

        self::assertSame(
            ExitCode::SUCCESS,
            $statusCode,
            $this->app->getDisplay(),
        );
    }

    /**
     * @test
     */
    public function it_runs_container_aware_commands(): void
    {
        $input = [
            'say-hello-aware',
            'name' => 'Igor',
        ];

        $statusCode = $this->app->run($input);

        self::assertSame(
            ExitCode::SUCCESS,
            $statusCode,
            $this->app->getDisplay(),
        );
    }

    /**
     * @test
     */
    public function it_warms_up_the_router_cache(): void
    {
        $matcherCache = __DIR__.'/App/var/cache/test/url_matching_routes.php';
        $generatorCache = __DIR__.'/App/var/cache/test/url_generating_routes.php';
        @unlink($matcherCache);
        @unlink($generatorCache);

        $statusCode = $this->app->run(['cache:warmup']);

        self::assertSame(
            ExitCode::SUCCESS,
            $statusCode,
            $this->app->getDisplay(),
        );
        self::assertFileExists($matcherCache);
        self::assertFileExists($generatorCache);
    }

    /**
     * @test
     */
    public function it_autoconfigures_commands(): void
    {
        $statusCode = $this->app->run(['autoconfigured']);

        self::assertSame(
            ExitCode::SUCCESS,
            $statusCode,
            $this->app->getDisplay(),
        );
    }

    /**
     * @test
     */
    public function it_registers_commands_without_a_static_name(): void
    {
        $statusCode = $this->app->run(['not-lazy']);

        self::assertSame(
            ExitCode::SUCCESS,
            $statusCode,
            $this->app->getDisplay(),
        );
    }

    /**
     * @test
     */
    public function it_displays_the_errors_of_commands_that_could_not_be_registered(): void
    {
        $application = new KernelApplication(new BrokenAppKernel('broken', false));
        $application->setAutoExit(false);
        $app = new ApplicationTester($application);

        $statusCode = $app->run(['list'], ['capture_stderr_separately' => true]);

        self::assertSame(ExitCode::SUCCESS, $statusCode, $app->getErrorOutput());
        self::assertStringContainsString('cache:warmup', $app->getDisplay());
        self::assertStringContainsString('Some commands could not be registered', $app->getErrorOutput());
        self::assertStringContainsString('Broken bundle commands', $app->getErrorOutput());
        self::assertStringContainsString('Broken command service', $app->getErrorOutput());
    }
}
