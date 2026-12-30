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

use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\HttpKernel\Attribute\Cache;

class ControllerAttributeTest extends TemporaryAppTestCase
{
    private const SERVICES = <<<'YAML'
        services:
            tests\Gnugat\MicroFrameworkBundle\App\Extra\CachedController:
                autoconfigure: true
                public: true

        YAML;

    protected function setUp(): void
    {
        parent::setUp();
        if (!class_exists(Cache::class)) {
            self::markTestSkipped('#[Cache] requires symfony/http-kernel 6.2');
        }
        $this->writeControllerRoutes();
    }

    /**
     * @test
     */
    public function it_fails_when_a_controller_attribute_would_be_ignored(): void
    {
        $this->write('config/services.yaml', self::SERVICES);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The "#[Symfony\Component\HttpKernel\Attribute\Cache]" attribute on "tests\Gnugat\MicroFrameworkBundle\App\Extra\CachedController::cached()" would be ignored');

        $this->get('/cached');
    }

    /**
     * @test
     */
    public function it_allows_controller_attributes_when_the_application_has_their_listener(): void
    {
        $this->write('config/services.yaml', self::SERVICES.<<<'YAML'
                Symfony\Component\HttpKernel\EventListener\CacheAttributeListener:
                    autoconfigure: true
            YAML);

        self::assertStringContainsString('max-age=60', $this->get('/cached')->headers->get('Cache-Control'));
    }
}
