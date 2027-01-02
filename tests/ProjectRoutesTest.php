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
use Symfony\Component\Config\Resource\SelfCheckingResourceChecker;

class ProjectRoutesTest extends TemporaryAppTestCase
{
    private const string CONTROLLER = 'tests\Gnugat\MicroFrameworkBundle\App\Extra\ExtraController';

    protected function setUp(): void
    {
        parent::setUp();

        // Its `#[Route]` attribute has the `/extra` path
        $this->write('config/services.yaml', "services:\n    ".self::CONTROLLER.":\n        autoconfigure: true\n");
    }

    #[Test]
    public function it_loads_the_same_files_as_symfony(): void
    {
        $this->writeRoute('config/routes/other/toolbar.yaml', 'other-env');
        $this->writeRoute('config/routes/temporary/monitoring.yaml', 'same-env');
        $this->writeRoute('config/routes/api.yaml', 'api');
        $this->write('config/routes/admin.php', "<?php\n\nreturn static function (\$routes): void {\n    \$routes->add('admin', '/admin')->controller('".self::CONTROLLER."');\n};\n");
        $this->writeRoute('config/routes.yaml', 'main', "controllers:\n    resource: routing.controllers\n\n");

        $this->assertStatusCodes(['/api' => 200, '/admin' => 200, '/main' => 200, '/extra' => 200, '/same-env' => 200, '/other-env' => 404]);
    }

    #[Test]
    public function it_only_loads_what_is_in_the_routes_file(): void
    {
        $this->writeRoute('config/routes.yaml', 'main');

        $this->assertStatusCodes(['/main' => 200, '/extra' => 404]);
    }

    #[Test]
    public function it_loads_the_controllers_without_the_routes_file(): void
    {
        $this->writeRoute('config/routes/api.yaml', 'api');

        $this->assertStatusCodes(['/api' => 200, '/extra' => 200]);
    }

    #[Test]
    public function it_refreshes_the_routes_when_files_are_added_or_removed_while_debugging(): void
    {
        $this->assertStatusCodes(['/api' => 404, '/main' => 404, '/extra' => 200], debug: true);

        $this->writeRoute('config/routes/api.yaml', 'api');
        $this->assertStatusCodes(['/api' => 200, '/main' => 404, '/extra' => 200], debug: true);

        $this->writeRoute('config/routes.yaml', 'main');
        $this->assertStatusCodes(['/api' => 200, '/main' => 200, '/extra' => 404], debug: true);

        $this->filesystem->remove("{$this->projectDir}/config/routes.yaml");
        $this->assertStatusCodes(['/api' => 200, '/main' => 404, '/extra' => 200], debug: true);
    }

    private function writeRoute(string $file, string $name, string $before = ''): void
    {
        $controller = self::CONTROLLER;
        $this->write($file, "{$before}{$name}:\n    path: /{$name}\n    controller: {$controller}\n");
    }

    /**
     * @param array<string, int> $expected
     */
    private function assertStatusCodes(array $expected, bool $debug = false): void
    {
        $actual = [];
        foreach (array_keys($expected) as $path) {
            // Symfony only checks once per process if the files have changed, and requests usually don't share theirs
            new \ReflectionProperty(SelfCheckingResourceChecker::class, 'cache')->setValue(null, []);
            $actual[$path] = $this->get($path, $debug)->getStatusCode();
        }

        self::assertSame($expected, $actual);
    }
}
