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
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Loader\AttributeServicesLoader;
use tests\Gnugat\MicroFrameworkBundle\App\AppKernel;
use tests\Gnugat\MicroFrameworkBundle\App\Game\Public\FizzBuzz;
use tests\Gnugat\MicroFrameworkBundle\App\NoRoutingsAppKernel;

class ApplicationTest extends TestCase
{
    private AppKernel $kernel;

    protected function setUp(): void
    {
        $this->kernel = new AppKernel('test', false);
        $this->kernel->boot();
    }

    #[Test]
    public function it_can_load_autowired_services(): void
    {
        self::assertTrue($this->kernel->getContainer()->has(
            // FizzBuzz is an autowired service that's marked as public so can be pulled from the container.
            // It depends on an autowired service that's marked as private.
            // This should prove that autowiring works.
            FizzBuzz::class,
        ));
    }

    #[Test]
    public function it_can_load_app_controllers_using_route_attribute(): void
    {
        $request = Request::create('/fizz-buzz?index=15');

        $response = $this->kernel->handle($request);

        self::assertSame(
            200,
            $response->getStatusCode(),
            $response->getContent(),
        );
    }

    #[Test]
    public function it_can_load_app_controllers_without_routing_configuration(): void
    {
        if (!class_exists(AttributeServicesLoader::class)) {
            self::markTestSkipped('Loading routes from services requires symfony/routing 7.4');
        }

        $kernel = new NoRoutingsAppKernel('no_routings', false);

        $response = $kernel->handle(Request::create('/fizz-buzz?index=15'));

        self::assertSame(200, $response->getStatusCode(), $response->getContent());
    }

    #[Test]
    public function it_autoconfigures_event_listeners(): void
    {
        $response = $this->kernel->handle(Request::create('/fizz-buzz?index=15'));

        self::assertSame('called', $response->headers->get('X-Listener'));
    }

    #[Test]
    public function it_can_convert_php_errors_to_responses(): void
    {
        $response = $this->kernel->handle(Request::create('/php-error'));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('PHP error', $response->getContent());
    }
}
