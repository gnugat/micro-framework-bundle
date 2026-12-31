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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class Utf8RoutingTest extends TemporaryAppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->write('config/services.yaml', <<<'YAML'
            services:
                tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController:
                    public: true

            YAML);
        $this->write('config/routings/words.yaml', <<<'YAML'
            word:
                path: /words/{word}
                controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController
                requirements: { word: '\w+' }
            word_without_utf8:
                path: /words-without-utf8/{word}
                controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController
                requirements: { word: '\w+' }
                utf8: false

            YAML);
    }

    #[Test]
    #[DataProvider('uris')]
    public function it_matches_routes(string $uri, int $statusCode): void
    {
        self::assertSame($statusCode, $this->get($uri)->getStatusCode());
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function uris(): iterable
    {
        yield 'ASCII characters' => ['/words/summer', 200];
        yield 'UTF-8 characters' => ['/words/%C3%A9t%C3%A9', 200];
        yield 'invalid UTF-8 characters' => ['/words/%E9t%E9', 404];
        yield 'ASCII characters, route without the utf8 option' => ['/words-without-utf8/summer', 200];
        yield 'UTF-8 characters, route without the utf8 option' => ['/words-without-utf8/%C3%A9t%C3%A9', 404];
    }
}
