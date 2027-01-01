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
use Symfony\Component\DependencyInjection\Exception\LogicException;

class ControllerAttributeTest extends TemporaryAppTestCase
{
    private const string SERVICES = <<<'YAML'
        services:
            tests\Gnugat\MicroFrameworkBundle\App\Extra\SignedController:
                autoconfigure: true

        YAML;

    #[Test]
    public function it_fails_when_a_controller_attribute_would_be_ignored(): void
    {
        $this->write('config/services.yaml', self::SERVICES);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The "#[Symfony\Component\HttpKernel\Attribute\IsSignatureValid]" attribute on "tests\Gnugat\MicroFrameworkBundle\App\Extra\SignedController::download()" would be ignored');

        $this->get('/signed');
    }

    #[Test]
    public function it_fails_when_is_granted_would_be_ignored(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            services:
                tests\Gnugat\MicroFrameworkBundle\App\Extra\SecuredController:
                    autoconfigure: true

            YAML);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The "#[Symfony\Component\Security\Http\Attribute\IsGranted]" attribute on "tests\Gnugat\MicroFrameworkBundle\App\Extra\SecuredController::admin()" would be ignored');

        $this->get('/private/admin');
    }

    #[Test]
    public function it_allows_controller_attributes_when_the_application_has_their_listener(): void
    {
        $this->write('config/services.yaml', self::SERVICES.<<<'YAML'
                Symfony\Component\HttpKernel\EventListener\ControllerAttributesListener:
                    arguments: [[]]

            YAML);

        self::assertSame(200, $this->get('/signed')->getStatusCode());
    }
}
