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

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Lock\LockFactory;
use tests\Gnugat\MicroFrameworkBundle\App\ComponentBundleAppKernel;

class ComponentBundleTest extends TemporaryAppTestCase
{
    #[Test]
    public function it_can_be_used_with_the_bundles_of_symfony_components(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            services:
                test.lock_factory:
                    alias: Symfony\Component\Lock\LockFactory
                    public: true

            YAML);
        $kernel = new ComponentBundleAppKernel($this->projectDir, false);
        $kernel->boot();

        $lockFactory = $kernel->getContainer()->get('test.lock_factory');

        self::assertInstanceOf(LockFactory::class, $lockFactory);
        self::assertTrue($lockFactory->createLock('test')->acquire());
    }

    #[Test]
    public function it_ignores_the_cache_warmers_removed_because_of_a_missing_service(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            services:
                tests\Gnugat\MicroFrameworkBundle\App\CacheWarmer\RecordDirectoriesCacheWarmer:
                    tags:
                        - kernel.cache_warmer
                        - { name: container.remove_if_missing, service: missing }

            YAML);

        self::assertSame(404, $this->get('/')->getStatusCode());
    }
}
