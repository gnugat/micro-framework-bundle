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
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use tests\Gnugat\MicroFrameworkBundle\App\MinimalAppKernel;

class ContainerTest extends TemporaryAppTestCase
{
    #[Test]
    public function it_resets_services_between_requests(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            services:
                tests\Gnugat\MicroFrameworkBundle\App\Extra\ResettableCounter:
                    autoconfigure: true
                    public: true
            YAML);
        $this->writeControllerRoutes();
        $kernel = new MinimalAppKernel($this->projectDir, false);

        self::assertSame('1', $kernel->handle(Request::create('/count'))->getContent());
        self::assertSame('1', $kernel->handle(Request::create('/count'))->getContent());
    }

    #[Test]
    public function it_has_a_clock(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            services:
                test.clock:
                    alias: Symfony\Component\Clock\ClockInterface
                    public: true
                test.psr_clock:
                    alias: Psr\Clock\ClockInterface
                    public: true
            YAML);
        $kernel = new MinimalAppKernel($this->projectDir, false);
        $kernel->boot();

        self::assertInstanceOf(ClockInterface::class, $kernel->getContainer()->get('test.clock'));
        self::assertSame($kernel->getContainer()->get('test.clock'), $kernel->getContainer()->get('test.psr_clock'));
    }
}
