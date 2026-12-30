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
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\EventDispatcher\ListenerIntrospectionInterface;
use tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController;
use tests\Gnugat\MicroFrameworkBundle\App\Service\Counter;
use tests\Gnugat\MicroFrameworkBundle\App\Service\CounterSubscriber;
use tests\Gnugat\MicroFrameworkBundle\App\Service\Dependencies;
use tests\Gnugat\MicroFrameworkBundle\App\Service\ListenerReader;
use tests\Gnugat\MicroFrameworkBundle\App\TemporaryAppKernel;

class AutowiringTest extends TestCase
{
    private const SERVICES = <<<'YAML'
        services:
            _defaults:
                autowire: true
                autoconfigure: true
                public: true

            tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController:
                public: false
            tests\Gnugat\MicroFrameworkBundle\App\Service\ArrayEnvVarLoader: ~
            tests\Gnugat\MicroFrameworkBundle\App\Service\Counter: ~
            tests\Gnugat\MicroFrameworkBundle\App\Service\CounterSubscriber: ~
            tests\Gnugat\MicroFrameworkBundle\App\Service\Dependencies:
                arguments:
                    $loadedEnvVar: '%env(MICRO_FRAMEWORK_BUNDLE_LOADED)%'

        YAML;

    private Filesystem $filesystem;
    private string $projectDir;
    private TemporaryAppKernel $kernel;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->projectDir = sys_get_temp_dir().'/'.uniqid('micro-framework-bundle-', true);
        $this->filesystem->dumpFile("{$this->projectDir}/config/services.yaml", self::SERVICES);
        $this->kernel = new TemporaryAppKernel($this->projectDir, false);
        $this->kernel->boot();
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->projectDir);
    }

    #[Test]
    public function it_makes_controllers_with_a_route_public(): void
    {
        $response = $this->kernel->handle(Request::create('/extra'));

        self::assertSame(200, $response->getStatusCode(), $response->getContent());
    }

    #[Test]
    public function it_resets_services_between_requests(): void
    {
        $this->kernel->handle(Request::create('/extra'));
        $counter = $this->kernel->getContainer()->get(Counter::class);
        self::assertSame(1, $counter->increment());
        self::assertSame(2, $counter->increment());

        $this->kernel->handle(Request::create('/extra'));

        self::assertSame($counter, $this->kernel->getContainer()->get(Counter::class));
        self::assertSame(1, $counter->increment());
    }

    #[Test]
    public function it_gets_environment_variables_from_loaders(): void
    {
        $dependencies = $this->kernel->getContainer()->get(Dependencies::class);

        self::assertSame('from the loader', $dependencies->loadedEnvVar);
    }

    #[Test]
    public function it_autowires_the_services_of_the_bundle(): void
    {
        $dependencies = $this->kernel->getContainer()->get(Dependencies::class);

        $eventDispatcher = $this->kernel->getContainer()->get('event_dispatcher');
        self::assertSame($eventDispatcher, $dependencies->eventDispatcher);
        self::assertSame($eventDispatcher, $dependencies->psrEventDispatcher);
        self::assertSame($this->projectDir, $dependencies->parameterBag->get('kernel.project_dir'));
        self::assertSame('/extra', $dependencies->urlGenerator->generate(ExtraController::class));
    }

    #[Test]
    public function it_autowires_the_introspection_of_listeners(): void
    {
        if (!is_subclass_of(EventDispatcher::class, ListenerIntrospectionInterface::class)) {
            self::markTestSkipped('Requires Symfony 8.2');
        }
        $this->filesystem->appendToFile("{$this->projectDir}/config/services.yaml", <<<'YAML'
                tests\Gnugat\MicroFrameworkBundle\App\Service\ListenerReader: ~

            YAML);
        $this->filesystem->remove("{$this->projectDir}/var/cache");
        $kernel = new TemporaryAppKernel($this->projectDir, true);
        $kernel->boot();

        self::assertTrue($kernel->getContainer()->get(ListenerReader::class)->listens('kernel.request'));
    }

    #[Test]
    public function it_gives_service_subscribers_their_services(): void
    {
        self::assertSame(1, $this->kernel->getContainer()->get(CounterSubscriber::class)->increment());
    }
}
