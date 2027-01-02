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

use Symfony\Component\Console\Tester\ApplicationTester;

/**
 * Always captures stderr separately, so that `getErrorOutput()` can be used.
 * By default, `ApplicationTester` merges stderr and stdout in `getDisplay()`.
 */
final class StderrApplicationTester extends ApplicationTester
{
    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $options
     */
    #[\Override]
    public function run(array $input, array $options = []): int
    {
        return parent::run($input, ['capture_stderr_separately' => true, ...$options]);
    }
}
