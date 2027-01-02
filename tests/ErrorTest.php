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
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\ErrorHandler\BufferingLogger;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use tests\Gnugat\MicroFrameworkBundle\App\BundlesAppKernel;
use tests\Gnugat\MicroFrameworkBundle\App\Extra\DeprecatedBundle;
use tests\Gnugat\MicroFrameworkBundle\App\MinimalAppKernel;

class ErrorTest extends TemporaryAppTestCase
{
    private const string SERVICES = <<<'YAML'
        services:
            _defaults:
                autowire: true
                autoconfigure: true
            tests\Gnugat\MicroFrameworkBundle\App\Extra\FailingController: ~
            tests\Gnugat\MicroFrameworkBundle\App\Extra\FailingCommand: ~
            tests\Gnugat\MicroFrameworkBundle\App\Extra\CustomErrorController:
                public: true

        YAML;

    protected function setUp(): void
    {
        parent::setUp();
        $this->write('config/services.yaml', self::SERVICES);
    }

    #[Test]
    #[DataProvider('errors')]
    public function it_has_error_pages(string $uri, int $statusCode): void
    {
        $response = $this->get($uri);

        self::assertSame($statusCode, $response->getStatusCode());
        self::assertStringContainsString('An Error Occurred', $response->getContent());
        self::assertStringNotContainsString('private', $response->getContent());
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function errors(): iterable
    {
        yield 'no route' => ['/unknown', 404];
        yield 'HTTP exception' => ['/forbidden', 403];
        yield 'exception with an HTTP status' => ['/gone', 410];
        yield 'exception' => ['/exception', 500];
        yield 'PHP error' => ['/error', 500];
    }

    #[Test]
    public function it_shows_the_exception_when_debugging(): void
    {
        $response = $this->get('/exception', debug: true);

        self::assertSame(500, $response->getStatusCode());
        self::assertStringContainsString('Something private', $response->getContent());
    }

    #[Test]
    public function it_uses_a_custom_error_controller(): void
    {
        $this->write('config/services.yaml', self::SERVICES.<<<'YAML'
            parameters:
                http_kernel.error_controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\CustomErrorController

            YAML);

        $response = $this->get('/forbidden');

        self::assertSame(403, $response->getStatusCode());
        self::assertSame('{"error":"Not for you"}', $response->getContent());
    }

    #[Test]
    public function it_does_not_handle_exceptions_without_an_error_controller(): void
    {
        $this->write('config/services.yaml', self::SERVICES."parameters:\n    http_kernel.error_controller: ~\n");

        $this->expectException(NotFoundHttpException::class);

        $this->get('/unknown');
    }

    #[Test]
    public function it_logs_exceptions(): void
    {
        $this->get('/exception');

        self::assertStringContainsString('Something private', $this->getLogs());
    }

    #[Test]
    public function it_logs_exceptions_with_the_logger_of_the_application(): void
    {
        $this->write('config/services.yaml', self::SERVICES.<<<'YAML'
                logger:
                    class: Symfony\Component\HttpKernel\Log\Logger
                    arguments: [~, '%kernel.project_dir%/application.log']

            YAML);

        $this->get('/exception');

        self::assertStringNotContainsString('Something private', $this->getLogs());
        self::assertStringContainsString('Something private', $this->filesystem->readFile("{$this->projectDir}/application.log"));
    }

    #[Test]
    public function it_logs_failed_commands(): void
    {
        $application = new KernelApplication(new MinimalAppKernel($this->projectDir, false));
        $application->setAutoExit(false);

        $statusCode = new ApplicationTester($application)->run(['command' => 'fail']);

        self::assertSame(1, $statusCode);
        self::assertStringContainsString('Error thrown while running command "fail". Message: "It failed"', $this->getLogs());
    }

    #[Test]
    public function it_logs_php_warnings_without_breaking_the_page(): void
    {
        $response = $this->getWithErrorHandler('/warning', debug: false);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Displayed', $response->getContent());
        self::assertStringContainsString('Something unexpected', $this->getLogs());
        self::assertStringNotContainsString('Something silenced', $this->getLogs());
        self::assertStringNotContainsString('Something deprecated', $this->getLogs());
    }

    #[Test]
    public function it_shows_php_warnings_when_debugging(): void
    {
        $response = $this->getWithErrorHandler('/warning', debug: true);

        self::assertSame(500, $response->getStatusCode());
        self::assertStringContainsString('Something unexpected', $response->getContent());
        self::assertStringContainsString('Something deprecated', $this->getLogs());
    }

    #[Test]
    public function it_logs_php_warnings_with_the_logger_of_the_application(): void
    {
        $this->write('config/services.yaml', self::SERVICES.<<<'YAML'
                logger:
                    class: Symfony\Component\HttpKernel\Log\Logger
                    arguments: [~, '%kernel.project_dir%/application.log']

            YAML);

        $this->getWithErrorHandler('/warning', debug: false);

        self::assertStringNotContainsString('Something unexpected', $this->getLogs());
        self::assertStringContainsString('Something unexpected', $this->filesystem->readFile("{$this->projectDir}/application.log"));
    }

    /**
     * Registers Symfony's error handler, as the Runtime component does.
     */
    #[Test]
    public function it_clears_the_cache_despite_deprecations(): void
    {
        // Creates the cache without loading the logger: `cache:clear` is usually run in another process
        set_error_handler(static fn (): bool => true);
        new BundlesAppKernel($this->projectDir, false, [DeprecatedBundle::class])->boot();
        restore_error_handler();

        $tester = $this->withErrorHandler(false, function (): ApplicationTester {
            $application = new KernelApplication(new BundlesAppKernel($this->projectDir, false, [DeprecatedBundle::class]));
            $application->setAutoExit(false);
            $tester = new ApplicationTester($application);
            $tester->run(['command' => 'cache:clear']);

            return $tester;
        });

        self::assertSame(0, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('Cache warmed up', $tester->getDisplay());
    }

    private function getWithErrorHandler(string $uri, bool $debug): Response
    {
        return $this->withErrorHandler($debug, fn (): Response => $this->get($uri, $debug));
    }

    /**
     * @template T
     *
     * @param \Closure(): T $callback
     *
     * @return T
     */
    private function withErrorHandler(bool $debug, \Closure $callback): mixed
    {
        $errorHandler = new ErrorHandler(new BufferingLogger(), $debug);
        set_error_handler([$errorHandler, 'handleError']);
        $errorReporting = error_reporting(\E_ALL & ~\E_DEPRECATED & ~\E_USER_DEPRECATED);
        try {
            return $callback();
        } finally {
            error_reporting($errorReporting);
            restore_error_handler();
        }
    }
}
