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
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use tests\Gnugat\MicroFrameworkBundle\App\AppKernel;

class ApplicationTest extends TestCase
{
    private AppKernel $kernel;

    protected function setUp(): void
    {
        $this->kernel = new AppKernel('test', false);
        $this->kernel->boot();
    }

    /**
     * @test
     */
    public function it_can_load_app_controllers_using_route_attribute(): void
    {
        $response = $this->kernel->handle(Request::create('/say-hello/Igor'));

        self::assertSame('Hello Igor!', $response->getContent());
    }

    /**
     * @test
     */
    public function it_only_loads_routes_for_the_current_environment(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->kernel->handle(Request::create('/only-in-prod'));
    }

    /**
     * @test
     */
    public function it_autoconfigures_event_listeners_and_subscribers(): void
    {
        $response = $this->kernel->handle(Request::create('/say-hello/Igor'));

        self::assertSame('called', $response->headers->get('X-Listener'));
        self::assertSame('called', $response->headers->get('X-Subscriber'));
    }

    /**
     * @test
     */
    public function it_can_convert_php_errors_to_responses(): void
    {
        $response = $this->kernel->handle(Request::create('/php-error'));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('PHP error', $response->getContent());
    }
}
