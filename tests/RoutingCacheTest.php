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

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use tests\Gnugat\MicroFrameworkBundle\App\Extra\CountingLoader;
use tests\Gnugat\MicroFrameworkBundle\App\TemporaryAppKernel;

class RoutingCacheTest extends TestCase
{
    private const NO_EXTRA_SERVICE = "services: {}\n";
    private const EXTRA_SERVICE = <<<'YAML'
        services:
            tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController:
                autoconfigure: true

        YAML;
    private const NO_EXTRA_ROUTE = "{}\n";
    private const EXTRA_ROUTE = <<<'YAML'
        extra:
            path: /extra
            controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController

        YAML;

    private Filesystem $filesystem;
    private string $projectDir;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->projectDir = sys_get_temp_dir().'/'.uniqid('micro-framework-bundle-', true);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->projectDir);
    }

    #[Test]
    public function it_refreshes_routes_from_the_configuration_when_debugging(): void
    {
        $this->write('config/services.yaml', self::EXTRA_SERVICE);
        $this->write('config/routings/extra.yaml', self::NO_EXTRA_ROUTE);
        self::assertSame(404, $this->getExtra(debug: true));

        $this->waitForNewModificationTime();
        $this->write('config/routings/extra.yaml', self::EXTRA_ROUTE);

        self::assertSame(200, $this->getExtra(debug: true));
    }

    #[Test]
    public function it_keeps_cached_routes_when_not_debugging(): void
    {
        $this->write('config/services.yaml', self::EXTRA_SERVICE);
        $this->write('config/routings/extra.yaml', self::NO_EXTRA_ROUTE);
        self::assertSame(404, $this->getExtra(debug: false));

        $this->waitForNewModificationTime();
        $this->write('config/routings/extra.yaml', self::EXTRA_ROUTE);

        self::assertSame(404, $this->getExtra(debug: false));
    }

    #[Test]
    public function it_refreshes_routes_from_controllers_when_debugging(): void
    {
        $this->write('config/services.yaml', self::NO_EXTRA_SERVICE);
        self::assertSame(404, $this->getExtra(debug: true));

        $this->waitForNewModificationTime();
        $this->write('config/services.yaml', self::EXTRA_SERVICE);
        self::assertSame(200, $this->getExtra(debug: true));

        $this->waitForNewModificationTime();
        $this->write('config/services.yaml', self::NO_EXTRA_SERVICE);
        self::assertSame(404, $this->getExtra(debug: true));
    }

    #[Test]
    public function it_loads_routes_from_controllers_when_the_routings_directory_is_empty(): void
    {
        $this->write('config/services.yaml', self::EXTRA_SERVICE);
        $this->write('config/routings/.gitkeep', '');
        self::assertSame(200, $this->getExtra(debug: true));

        $this->waitForNewModificationTime();
        $this->write('config/routings/extra.yaml', self::NO_EXTRA_ROUTE);
        self::assertSame(404, $this->getExtra(debug: true));
    }

    #[Test]
    public function it_only_creates_the_route_loaders_when_routes_are_not_cached(): void
    {
        $this->write('config/services.yaml', self::EXTRA_SERVICE.<<<'YAML'
                tests\Gnugat\MicroFrameworkBundle\App\Extra\CountingLoader:
                    tags: [routing.loader]

            YAML);
        $this->write('config/routings/extra.yaml', self::EXTRA_ROUTE);

        CountingLoader::$instances = 0;
        self::assertSame(200, $this->getExtra(debug: false));
        self::assertSame(1, CountingLoader::$instances);

        self::assertSame(200, $this->getExtra(debug: false));
        self::assertSame(1, CountingLoader::$instances);
    }

    #[Test]
    public function it_replaces_the_parameters_in_routes(): void
    {
        $this->write('config/services.yaml', "parameters:\n    extra_path: extra\n\n".self::EXTRA_SERVICE);
        $this->write('config/routings/extra.yaml', str_replace('path: /extra', "path: '/%extra_path%'", self::EXTRA_ROUTE));

        self::assertSame(200, $this->getExtra(debug: false));
    }

    #[Test]
    public function it_loads_routes_without_deprecations(): void
    {
        $this->write('config/services.yaml', self::EXTRA_SERVICE);
        $this->write('config/routings/extra.yaml', self::EXTRA_ROUTE);

        $deprecations = [];
        set_error_handler(static function (int $type, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_USER_DEPRECATED);

        try {
            $statusCode = $this->getExtra(debug: false);
        } finally {
            restore_error_handler();
        }

        self::assertSame(200, $statusCode);
        self::assertSame([], $deprecations);
    }

    private function getExtra(bool $debug): int
    {
        $kernel = new TemporaryAppKernel($this->projectDir, $debug);

        try {
            return $kernel->handle(Request::create('/extra'))->getStatusCode();
        } catch (NotFoundHttpException $e) {
            return $e->getStatusCode();
        }
    }

    private function write(string $path, string $content): void
    {
        $this->filesystem->dumpFile("{$this->projectDir}/{$path}", $content);
    }

    private function waitForNewModificationTime(): void
    {
        sleep(1); // It's in seconds
        clearstatcache();
    }
}
