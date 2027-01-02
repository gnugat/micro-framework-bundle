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
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\MercureBundle\MercureBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Asset\AssetBundle;
use Symfony\Component\Cache\CacheBundle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\WebpackEncoreBundle\WebpackEncoreBundle;
use tests\Gnugat\MicroFrameworkBundle\App\BundlesAppKernel;

class TwigBundleTest extends TemporaryAppTestCase
{
    private const string SERVICES = <<<'YAML'
        services:
            tests\Gnugat\MicroFrameworkBundle\App\Extra\TwigController:
                autoconfigure: true
                autowire: true

        YAML;

    private const string TEMPLATE = "{{ name }} {{ path('twig') }} {{ url('twig') }} {{ absolute_url('/a.css') }}";
    private const string PAGE = 'Twig /twig http://localhost/twig http://localhost/a.css';

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function it_supports_templates(bool $debug): void
    {
        $this->write('config/services.yaml', self::SERVICES);
        $this->write('templates/page.html.twig', self::TEMPLATE);

        $response = $this->render('/twig', $debug);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(self::PAGE, $response->getContent());
    }

    /**
     * @param list<class-string> $bundles
     */
    #[Test]
    #[DataProvider('bundles_with_twig_functions')]
    public function it_supports_bundles_with_twig_functions(array $bundles, string $config, string $template, string $page): void
    {
        $this->write('config/services.yaml', $config.self::SERVICES);
        $this->write('public/build/entrypoints.json', '{"entrypoints": {"app": {"js": ["/build/app.js"]}}}');
        $this->write('templates/page.html.twig', $template);

        $response = $this->render('/twig', false, $bundles);

        self::assertSame($page, $response->getContent());
    }

    /**
     * @return iterable<string, array{list<class-string>, string, string, string}>
     */
    public static function bundles_with_twig_functions(): iterable
    {
        yield 'symfony/mercure-bundle' => [
            [MercureBundle::class],
            <<<'YAML'
                mercure:
                    hubs:
                        default:
                            url: https://example.com/hub
                            jwt:
                                secret: '!ChangeThisMercureHubJWTSecretKey!'
                                claims: { iss: https://localhost, sub: app, client_id: app }


                YAML,
            "{{ mercure('news')|raw }}",
            'https://example.com/hub?match=news',
        ];
        yield 'symfony/stimulus-bundle' => [
            [StimulusBundle::class],
            '',
            "<p {{ stimulus_controller('hello') }}></p>",
            '<p data-controller="hello"></p>',
        ];
        yield 'symfony/webpack-encore-bundle' => [
            [AssetBundle::class, CacheBundle::class, WebpackEncoreBundle::class],
            <<<'YAML'
                webpack_encore:
                    output_path: '%kernel.project_dir%/public/build'


                YAML,
            "{{ encore_entry_script_tags('app') }}",
            '<script src="/build/app.js"></script>',
        ];
    }

    #[Test]
    public function it_supports_templates_for_error_pages(): void
    {
        $this->write('config/services.yaml', self::SERVICES);
        $this->write('templates/bundles/TwigBundle/Exception/error404.html.twig', 'Custom {{ status_code }}');

        $response = $this->render('/missing', false);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('Custom 404', $response->getContent());
    }

    #[Test]
    public function it_supports_templates_without_error_pages(): void
    {
        $this->write('config/services.yaml', "parameters:\n    http_kernel.error_controller: ~\n\n".self::SERVICES);
        $this->write('templates/page.html.twig', self::TEMPLATE);

        self::assertSame(self::PAGE, $this->render('/twig', false)->getContent());
    }

    /**
     * @param list<class-string> $bundles
     */
    private function render(string $uri, bool $debug, array $bundles = []): Response
    {
        return new BundlesAppKernel($this->projectDir, $debug, [TwigBundle::class, ...$bundles])->handle(Request::create($uri));
    }
}
