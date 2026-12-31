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

namespace tests\Gnugat\MicroFrameworkBundle\App\Service;

use Symfony\Contracts\Service\ResetInterface;

class Counter implements ResetInterface
{
    private int $count = 0;

    public function increment(): int
    {
        return ++$this->count;
    }

    #[\Override]
    public function reset(): void
    {
        $this->count = 0;
    }
}
