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

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use tests\Gnugat\MicroFrameworkBundle\App\MinimalAppKernel;

/**
 * Each test has its own application, in a temporary directory.
 */
abstract class TemporaryAppTestCase extends TestCase
{
    protected $filesystem;
    protected $projectDir;
    private $errorLog;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->projectDir = sys_get_temp_dir().'/'.uniqid('micro-framework-bundle-', true);
        $this->filesystem->mkdir($this->projectDir);
        // Symfony's `Logger` uses `error_log()`
        $this->errorLog = (string) ini_set('error_log', $this->projectDir.'/error.log');
    }

    protected function tearDown(): void
    {
        ini_set('error_log', $this->errorLog);
        $this->filesystem->remove($this->projectDir);
    }

    protected function write(string $path, string $content): void
    {
        $this->filesystem->dumpFile("{$this->projectDir}/{$path}", $content);
    }

    protected function writeControllerRoutes(): void
    {
        $this->write('config/routings/controllers.yaml', <<<'YAML'
extra:
    path: /extra
    controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController
forbidden:
    path: /forbidden
    controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\FailingController::forbidden
exception:
    path: /exception
    controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\FailingController::exception
warning:
    path: /warning
    controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\FailingController::warning
count:
    path: /count
    controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\ResettableCounter::count
YAML
        );
    }

    protected function get(string $uri, bool $debug = false): Response
    {
        return (new MinimalAppKernel($this->projectDir, $debug))->handle(Request::create($uri));
    }

    protected function getLogs(): string
    {
        $path = "{$this->projectDir}/error.log";

        return is_file($path) ? file_get_contents($path) : '';
    }
}
