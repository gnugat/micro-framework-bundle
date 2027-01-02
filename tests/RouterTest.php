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

class RouterTest extends TemporaryAppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->write('config/services.yaml', <<<'YAML'
            services:
                _defaults:
                    autowire: true
                    autoconfigure: true

                tests\Gnugat\MicroFrameworkBundle\App\Extra\RouterController: ~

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
        yield 'UTF-8 characters' => ['/words/%C3%A9t%C3%A9', 200];
        yield 'invalid UTF-8 characters' => ['/words/%E9t%E9', 404];
        yield 'UTF-8 characters, route without the utf8 option' => ['/bytes/%C3%A9t%C3%A9', 404];
    }

    #[Test]
    public function it_uses_services_in_the_conditions_of_routes(): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            services:
                _defaults:
                    autoconfigure: true

                tests\Gnugat\MicroFrameworkBundle\App\Extra\ConditionController: ~
                tests\Gnugat\MicroFrameworkBundle\App\Extra\HasToken: ~

                # Only registered by Symfony when ExpressionLanguage isn't a development dependency, as it is in this bundle
                router.expression_language_provider:
                    class: Symfony\Component\Routing\Matcher\ExpressionLanguageProvider
                    arguments: [!tagged_locator { tag: routing.expression_language_function, index_by: function }]
                    tags: [routing.expression_language_provider]

            YAML);

        self::assertSame(200, $this->get('/condition?token=42')->getStatusCode());
        self::assertSame(404, $this->get('/condition')->getStatusCode());
    }

    #[Test]
    public function it_generates_urls_that_do_not_match_the_requirements_when_not_debugging(): void
    {
        self::assertSame('/numbers/one', $this->get('/generate')->getContent());
        self::assertSame(500, $this->get('/generate', debug: true)->getStatusCode());
    }

    #[Test]
    public function it_names_routes_after_their_controller(): void
    {
        self::assertSame('tests_gnugat_microframework_app_extra_router_routename', $this->get('/route-name')->getContent());
    }

    #[Test]
    #[DataProvider('resources')]
    public function it_loads_routes_from_the_configured_resource(string $configuration): void
    {
        $this->write('config/services.yaml', <<<'YAML'
            services:
                tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController:
                    autoconfigure: true

            YAML.$configuration);
        $this->write('config/routes/ignored.yaml', "{}\n");
        $this->write('config/other/other.yaml', <<<'YAML'
            other:
                path: /other
                controller: tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController

            YAML);

        self::assertSame(200, $this->get('/other')->getStatusCode());
        self::assertSame(404, $this->get('/extra')->getStatusCode());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function resources(): iterable
    {
        yield 'router configuration' => [<<<'YAML'
            router:
                resource: '%kernel.project_dir%/config/other/other.yaml'

            YAML];
        yield 'parameter' => [<<<'YAML'
            parameters:
                router.resource: '%kernel.project_dir%/config/other'

            YAML];
        yield 'parameter with a type' => [<<<'YAML'
            parameters:
                router.resource: '%kernel.project_dir%/config/other/other.yaml'
                router.resource_type: yaml

            YAML];
    }
}
