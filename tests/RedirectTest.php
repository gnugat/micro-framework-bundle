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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class RedirectTest extends TemporaryAppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->write('config/services.yaml', <<<'YAML'
            services:
                tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController:
                    autoconfigure: true

            YAML);
        $this->write('config/routes/redirects.yaml', <<<'YAML'
            without_slash:
                path: /without-slash
                controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController
            with_slash:
                path: /with-slash/
                controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController
            https:
                path: /https
                controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController
                schemes: [https]
            old:
                path: /old
                redirect_to_route: without_slash
            external:
                path: /external
                redirect_to: https://example.com

            YAML);
    }

    #[Test]
    #[DataProvider('redirects')]
    public function it_redirects(string $uri, int $statusCode, string $location): void
    {
        $response = $this->get($uri);

        self::assertSame($statusCode, $response->getStatusCode());
        self::assertSame($location, $response->headers->get('Location'));
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function redirects(): iterable
    {
        yield 'extra trailing slash' => ['/without-slash/?page=2', 301, 'http://localhost/without-slash?page=2'];
        yield 'missing trailing slash' => ['/with-slash', 301, 'http://localhost/with-slash/'];
        yield 'https' => ['/https', 301, 'https://localhost/https'];
        yield 'redirect_to_route' => ['/old', 302, 'http://localhost/without-slash'];
        yield 'redirect_to' => ['/external', 302, 'https://example.com'];
    }

    #[Test]
    public function it_does_not_redirect_exact_urls(): void
    {
        self::assertSame(200, $this->get('/without-slash')->getStatusCode());
        self::assertSame(200, $this->get('/with-slash/')->getStatusCode());
        self::assertSame(200, $this->get('https://localhost/https')->getStatusCode());
    }
}
