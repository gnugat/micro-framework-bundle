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

namespace Gnugat\MicroFrameworkBundle\Test;

use Gnugat\MicroFrameworkBundle\Service\KernelApplication;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Keeps the kernel in memory between tests, as the worker mode does between requests.
 */
final class SingletonTestKernel
{
    /** @var array<class-string<KernelInterface>, KernelApplication> */
    private static array $applications = [];

    /** @var array<class-string<KernelInterface>, KernelInterface> */
    private static array $kernels = [];

    /**
     * @param class-string<KernelInterface>|null $class by default, the one from the `KERNEL_CLASS` environment variable
     */
    public static function get(?string $class = null): KernelInterface
    {
        $class ??= self::getKernelClass();
        if (!isset(self::$kernels[$class])) {
            $kernel = new $class('test', false);
            $kernel->boot();
            self::$kernels[$class] = $kernel;
        }

        return self::$kernels[$class];
    }

    /**
     * The tester is a new one each time, as it keeps the interactive inputs between runs.
     *
     * @param class-string<KernelInterface>|null $class by default, the one from the `KERNEL_CLASS` environment variable
     */
    public static function getApplication(?string $class = null): StderrApplicationTester
    {
        $class ??= self::getKernelClass();
        if (!isset(self::$applications[$class])) {
            $application = new KernelApplication(self::get($class));
            $application->setAutoExit(false);
            self::$applications[$class] = $application;
        }

        return new StderrApplicationTester(self::$applications[$class]);
    }

    /**
     * @return class-string<KernelInterface>
     */
    private static function getKernelClass(): string
    {
        $class = $_SERVER['KERNEL_CLASS'] ?? $_ENV['KERNEL_CLASS'] ?? null;
        if (!\is_string($class) || !is_subclass_of($class, KernelInterface::class)) {
            throw new \LogicException('Set the `KERNEL_CLASS` environment variable to the class of the kernel (e.g. in `.env.test`)');
        }

        return $class;
    }
}
