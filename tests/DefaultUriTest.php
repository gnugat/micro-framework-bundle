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
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use tests\Gnugat\MicroFrameworkBundle\App\TemporaryAppKernel;

class DefaultUriTest extends TestCase
{
    private const string SERVICES = <<<'YAML'
        services:
            tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController:
                autoconfigure: true
            tests\Gnugat\MicroFrameworkBundle\App\Extra\GenerateUrlCommand:
                autowire: true
                autoconfigure: true
            tests\Gnugat\MicroFrameworkBundle\App\Extra\RunCommandController:
                autowire: true
                autoconfigure: true

        YAML;
    private const string ROUTE = <<<'YAML'
        extra:
            path: /extra
            controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController
        run_command:
            path: /run-command
            controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\RunCommandController

        YAML;

    private Filesystem $filesystem;
    private string $projectDir;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->projectDir = sys_get_temp_dir().'/'.uniqid('micro-framework-bundle-', true);
        $this->filesystem->dumpFile("{$this->projectDir}/config/services.yaml", self::SERVICES);
        $this->filesystem->dumpFile("{$this->projectDir}/config/routes/extra.yaml", self::ROUTE);
    }

    protected function tearDown(): void
    {
        unset($_ENV['DEFAULT_URI']);
        $this->filesystem->remove($this->projectDir);
    }

    #[Test]
    public function it_generates_urls_with_localhost_by_default(): void
    {
        self::assertSame('http://localhost/extra', $this->generateUrl());
    }

    #[Test]
    public function it_generates_urls_with_localhost_when_the_default_uri_is_empty(): void
    {
        $_ENV['DEFAULT_URI'] = '';

        self::assertSame('http://localhost/extra', $this->generateUrl());
    }

    #[Test]
    public function it_generates_urls_with_the_default_uri(): void
    {
        $_ENV['DEFAULT_URI'] = 'https://example.com:8443/shop';

        self::assertSame('https://example.com:8443/shop/extra', $this->generateUrl());
    }

    #[Test]
    public function it_does_not_need_the_cache_to_be_cleared_when_the_default_uri_changes(): void
    {
        $_ENV['DEFAULT_URI'] = 'https://old.example.com';
        self::assertSame('https://old.example.com/extra', $this->generateUrl());

        $_ENV['DEFAULT_URI'] = 'https://new.example.com';
        self::assertSame('https://new.example.com/extra', $this->generateUrl());
    }

    #[Test]
    public function it_keeps_the_host_of_the_request_when_a_command_is_run_while_handling_it(): void
    {
        $_ENV['DEFAULT_URI'] = 'https://example.com:8443/shop';

        $kernel = new TemporaryAppKernel($this->projectDir, false);
        $response = $kernel->handle(Request::create('http://request.example.com/run-command'));

        self::assertSame('http://request.example.com/extra', $response->getContent());
    }

    #[Test]
    public function it_generates_urls_with_the_base_url_parameter(): void
    {
        $_ENV['DEFAULT_URI'] = 'https://example.com';
        $this->filesystem->appendToFile(
            "{$this->projectDir}/config/services.yaml",
            "parameters:\n    router.request_context.base_url: https://parameter.example.com\n",
        );

        self::assertSame('https://parameter.example.com/extra', $this->generateUrl());
    }

    private function generateUrl(): string
    {
        $application = new KernelApplication(new TemporaryAppKernel($this->projectDir, false));
        $application->setAutoExit(false);
        $applicationTester = new ApplicationTester($application);
        self::assertSame(0, $applicationTester->run(['command' => 'generate-url']), $applicationTester->getDisplay());

        return $applicationTester->getDisplay();
    }
}
