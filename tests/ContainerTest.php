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

use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use tests\Gnugat\MicroFrameworkBundle\App\MinimalAppKernel;

class ContainerTest extends TemporaryAppTestCase
{
    /**
     * @test
     */
    public function it_resets_services_between_requests(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
services:
    tests\Gnugat\MicroFrameworkBundle\App\Extra\ResettableCounter:
        autoconfigure: true
        public: true
YAML
        );
        $this->writeControllerRoutes();
        $kernel = new MinimalAppKernel($this->projectDir, false);

        self::assertSame('1', $kernel->handle(Request::create('/count'))->getContent());
        self::assertSame('1', $kernel->handle(Request::create('/count'))->getContent());
    }

    /**
     * @test
     */
    public function it_loads_the_routes_next_to_the_kernel(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
services:
    tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController:
        public: true
YAML
        );
        $this->write('src/config/routings/extra.yaml', <<<'YAML'
extra:
    path: /extra
    controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController
YAML
        );

        self::assertSame(200, $this->get('/extra')->getStatusCode());
    }

    /**
     * @test
     */
    public function it_autoconfigures_environment_variable_processors(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
parameters:
    env(GREETING): olleh
services:
    tests\Gnugat\MicroFrameworkBundle\App\Extra\ReverseEnvVarProcessor:
        autoconfigure: true
    greeting:
        class: ArrayObject
        arguments: [['%env(reverse:GREETING)%']]
        public: true
YAML
        );
        $kernel = new MinimalAppKernel($this->projectDir, false);
        $kernel->boot();

        self::assertSame(['hello'], $kernel->getContainer()->get('greeting')->getArrayCopy());
    }

    /**
     * @test
     */
    public function it_has_a_clock(): void
    {
        if (!class_exists(Clock::class)) {
            self::markTestSkipped('The Clock class requires symfony/clock 6.3');
        }
        $this->write('config/services.yaml', <<<'YAML'
services:
    test.clock:
        alias: Symfony\Component\Clock\ClockInterface
        public: true
    test.psr_clock:
        alias: Psr\Clock\ClockInterface
        public: true
YAML
        );
        $kernel = new MinimalAppKernel($this->projectDir, false);
        $kernel->boot();

        self::assertInstanceOf(ClockInterface::class, $kernel->getContainer()->get('test.clock'));
        self::assertSame($kernel->getContainer()->get('test.clock'), $kernel->getContainer()->get('test.psr_clock'));
    }
}
