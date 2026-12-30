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
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\HttpKernel\Attribute\IsSignatureValid;

class ControllerAttributeTest extends TemporaryAppTestCase
{
    private const SERVICES = <<<'YAML'
        services:
            tests\Gnugat\MicroFrameworkBundle\App\Extra\SignedController:
                autoconfigure: true
                public: true

        YAML;

    protected function setUp(): void
    {
        parent::setUp();
        if (!class_exists(IsSignatureValid::class)) {
            self::markTestSkipped('#[IsSignatureValid] requires symfony/http-kernel 7.4');
        }
    }

    #[Test]
    public function it_fails_when_a_controller_attribute_would_be_ignored(): void
    {
        $this->write('config/services.yaml', self::SERVICES);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The "#[Symfony\Component\HttpKernel\Attribute\IsSignatureValid]" attribute on "tests\Gnugat\MicroFrameworkBundle\App\Extra\SignedController::download()" would be ignored');

        $this->get('/signed');
    }

    #[Test]
    public function it_allows_controller_attributes_when_the_application_has_their_listener(): void
    {
        $this->write('config/services.yaml', self::SERVICES.<<<'YAML'
                Symfony\Component\HttpKernel\EventListener\IsSignatureValidAttributeListener:
                    arguments: ['@signer']
                signer:
                    class: Symfony\Component\HttpFoundation\UriSigner
                    arguments: [secret]

            YAML);

        self::assertSame(200, $this->get('/signed')->getStatusCode());
    }
}
