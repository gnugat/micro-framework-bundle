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
use Symfony\Component\DependencyInjection\ContainerInterface;
use tests\Gnugat\MicroFrameworkBundle\App\MinimalAppKernel;

class PublicServicesInTestsTest extends TemporaryAppTestCase
{
    private const string SERVICES = <<<'YAML'
        services:
            app.used: { class: ArrayObject }
            app.used_alias: '@app.used'
            app.unused: { class: ArrayObject }
            app.unused_and_broken: { class: ArrayObject, arguments: ['@missing'] }
            app.public:
                class: ArrayObject
                public: true
                arguments: [['@app.used_alias']]

        YAML;

    protected function setUp(): void
    {
        parent::setUp();
        $this->write('config/services.yaml', self::SERVICES);
    }

    #[Test]
    public function it_gives_private_services_in_tests(): void
    {
        $container = $this->getContainer('test');

        $service = $container->get('app.used');

        self::assertInstanceOf(\ArrayObject::class, $service);
        self::assertSame($service, $container->get('app.used_alias'));
        self::assertSame([$service], (array) $container->get('app.public'));
    }

    #[Test]
    public function it_does_not_keep_unused_services(): void
    {
        $container = $this->getContainer('test');

        self::assertFalse($container->has('app.unused'));
        self::assertFalse($container->has('app.unused_and_broken'));
    }

    #[Test]
    public function it_keeps_services_private_in_the_other_environments(): void
    {
        $container = $this->getContainer('prod');

        self::assertTrue($container->has('app.public'));
        self::assertFalse($container->has('app.used'));
        self::assertFalse($container->has('app.used_alias'));
    }

    private function getContainer(string $environment): ContainerInterface
    {
        $kernel = new MinimalAppKernel($this->projectDir, false, environment: $environment);
        $kernel->boot();

        return $kernel->getContainer();
    }
}
