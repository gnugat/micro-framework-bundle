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
    protected Filesystem $filesystem;
    protected string $projectDir;
    private string $errorLog;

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

    /**
     * Before Symfony 7.4, they can only be loaded from the directory of the controllers.
     */
    protected function writeControllerRoutes(): void
    {
        $directory = __DIR__.'/App/Extra';
        $this->write('config/routings/controllers.yaml', <<<YAML
            controllers:
                resource:
                    path: {$directory}
                    namespace: tests\Gnugat\MicroFrameworkBundle\App\Extra
                type: attribute

            YAML);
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
