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
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\EventListener\ControllerAttributesListener;
use tests\Gnugat\MicroFrameworkBundle\App\Extra\FakeAccessTokenHandler;
use tests\Gnugat\MicroFrameworkBundle\App\SecurityBundleAppKernel;

class SecurityBundleTest extends TemporaryAppTestCase
{
    private const string SERVICES = <<<'YAML'
        security:
            password_hashers:
                Symfony\Component\Security\Core\User\InMemoryUser: plaintext
            providers:
                users:
                    memory:
                        users:
                            alice: { password: secret, roles: [ROLE_ADMIN] }
                            bob: { password: secret, roles: [ROLE_USER] }
            firewalls:
                main:
                    pattern: ^/private
                    stateless: true
                    http_basic: ~
            access_control:
                - { path: ^/private, roles: IS_AUTHENTICATED }

        services:
            tests\Gnugat\MicroFrameworkBundle\App\Extra\SecuredController:
                autoconfigure: true

        YAML;

    private const string CSRF_CONTROLLER = <<<'YAML'
            tests\Gnugat\MicroFrameworkBundle\App\Extra\CsrfController:
                autoconfigure: true

        YAML;

    #[Test]
    #[TestWith([null, '/private', 401])]
    #[TestWith(['bob', '/private', 200])]
    #[TestWith([null, '/private/admin', 401])]
    #[TestWith(['bob', '/private/admin', 403])]
    #[TestWith(['alice', '/private/admin', 200])]
    public function it_supports_firewalls_and_is_granted(?string $user, string $uri, int $statusCode): void
    {
        $this->write('config/services.yaml', self::SERVICES);

        self::assertSame($statusCode, $this->getStatusCode($uri, $user));
    }

    #[Test]
    #[TestWith([null, 401])]
    #[TestWith(['invalid', 401])]
    #[TestWith(['valid', 200])]
    public function it_supports_access_tokens(?string $token, int $statusCode): void
    {
        $handler = FakeAccessTokenHandler::class;
        $this->write('config/services.yaml', str_replace('http_basic: ~', "access_token: { token_handler: {$handler} }", self::SERVICES)."    {$handler}: ~\n");
        $server = null === $token ? [] : ['HTTP_AUTHORIZATION' => "Bearer {$token}"];

        $response = new SecurityBundleAppKernel($this->projectDir, false)->handle(Request::create('/private', server: $server));

        self::assertSame($statusCode, $response->getStatusCode());
    }

    #[Test]
    public function it_does_not_ignore_is_granted_when_the_listener_of_controller_attributes_is_only_loaded(): void
    {
        self::assertTrue(class_exists(ControllerAttributesListener::class));
        $this->write('config/services.yaml', self::SERVICES);

        self::assertSame(403, $this->getStatusCode('/private/admin', 'bob'));
    }

    #[Test]
    public function it_supports_is_granted_when_the_application_has_the_listener_of_controller_attributes(): void
    {
        $this->write('config/services.yaml', self::SERVICES.<<<'YAML'
                Symfony\Component\HttpKernel\EventListener\ControllerAttributesListener:
                    autoconfigure: true
                    arguments: [[]]

            YAML);

        self::assertSame(403, $this->getStatusCode('/private/admin', 'bob'));
        self::assertSame(200, $this->getStatusCode('/private/admin', 'alice'));
    }

    #[Test]
    public function it_fails_when_is_csrf_token_valid_would_be_ignored(): void
    {
        $this->write('config/services.yaml', self::SERVICES.self::CSRF_CONTROLLER);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The "#[Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid]" attribute on "tests\Gnugat\MicroFrameworkBundle\App\Extra\CsrfController::submit()" would be ignored');

        $this->getStatusCode('/private/form', 'bob');
    }

    #[Test]
    #[TestWith(['valid', 200])]
    #[TestWith(['invalid', 403])]
    public function it_supports_is_csrf_token_valid_when_the_application_has_a_token_manager(string $token, int $statusCode): void
    {
        self::assertTrue(class_exists(ControllerAttributesListener::class));
        $this->write('config/services.yaml', self::SERVICES.self::CSRF_CONTROLLER.<<<'YAML'
                security.csrf.token_manager:
                    class: tests\Gnugat\MicroFrameworkBundle\App\Extra\FakeCsrfTokenManager

            YAML);

        self::assertSame($statusCode, $this->getStatusCode("/private/form?_token={$token}", 'bob'));
    }

    private function getStatusCode(string $uri, ?string $user): int
    {
        $server = null === $user ? [] : ['PHP_AUTH_USER' => $user, 'PHP_AUTH_PW' => 'secret'];
        $request = Request::create($uri, server: $server);

        return new SecurityBundleAppKernel($this->projectDir, false)->handle($request)->getStatusCode();
    }
}
