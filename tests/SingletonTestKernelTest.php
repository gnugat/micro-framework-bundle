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

use Gnugat\MicroFrameworkBundle\Test\SingletonTestKernel;
use Gnugat\MicroFrameworkBundle\Test\StderrApplicationTester;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\StreamableInputInterface;
use tests\Gnugat\MicroFrameworkBundle\App\AppKernel;
use tests\Gnugat\MicroFrameworkBundle\App\NoRoutesAppKernel;

class SingletonTestKernelTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['KERNEL_CLASS']);
    }

    #[Test]
    public function it_creates_the_kernel_once(): void
    {
        $_SERVER['KERNEL_CLASS'] = AppKernel::class;

        $kernel = SingletonTestKernel::get();

        self::assertInstanceOf(AppKernel::class, $kernel);
        self::assertSame('test', $kernel->getEnvironment());
        self::assertFalse($kernel->isDebug());
        self::assertSame($kernel, SingletonTestKernel::get());
    }

    #[Test]
    public function it_has_one_kernel_for_each_class(): void
    {
        $kernel = SingletonTestKernel::get(AppKernel::class);
        $otherKernel = SingletonTestKernel::get(NoRoutesAppKernel::class);

        self::assertInstanceOf(NoRoutesAppKernel::class, $otherKernel);
        self::assertNotSame($kernel, $otherKernel);
        self::assertSame($kernel, SingletonTestKernel::get(AppKernel::class));
    }

    #[Test]
    public function it_runs_commands(): void
    {
        $application = SingletonTestKernel::getApplication(AppKernel::class);

        $application->run(['command' => 'list']);

        self::assertSame(Command::SUCCESS, $application->getStatusCode());
        self::assertStringContainsString('env: test, debug: false', $application->getDisplay());
        self::assertSame('', $application->getErrorOutput());
    }

    #[Test]
    public function it_gives_the_errors_of_commands(): void
    {
        $application = SingletonTestKernel::getApplication(AppKernel::class);

        $application->run(['command' => 'missing']);

        self::assertNotSame(Command::SUCCESS, $application->getStatusCode());
        self::assertSame('', $application->getDisplay());
        self::assertStringContainsString('Command "missing" is not defined.', $application->getErrorOutput());
    }

    #[Test]
    public function it_does_not_keep_interactive_inputs_between_tests(): void
    {
        $application = SingletonTestKernel::getApplication(AppKernel::class);
        $application->setInputs(['yes']);
        $application->run(['command' => 'list']);

        $otherApplication = SingletonTestKernel::getApplication(AppKernel::class);
        $otherApplication->run(['command' => 'list']);

        self::assertIsResource($this->getStream($application));
        self::assertNull($this->getStream($otherApplication));
    }

    #[Test]
    #[TestWith([null])]
    #[TestWith(['App\MissingKernel'])]
    #[TestWith([self::class])]
    public function it_needs_the_class_of_the_kernel(?string $class): void
    {
        if (null !== $class) {
            $_SERVER['KERNEL_CLASS'] = $class;
        }

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('KERNEL_CLASS');

        SingletonTestKernel::get();
    }

    /**
     * @return resource|null
     */
    private function getStream(StderrApplicationTester $application): mixed
    {
        /** @var StreamableInputInterface $input */
        $input = $application->getInput();

        return $input->getStream();
    }
}
