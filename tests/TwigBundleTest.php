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
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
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

    private function render(string $uri, bool $debug): Response
    {
        return new BundlesAppKernel($this->projectDir, $debug, [TwigBundle::class])->handle(Request::create($uri));
    }
}
