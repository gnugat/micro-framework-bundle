<?php

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace tests\Gnugat\MicroFrameworkBundle\App\Extra;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Service\ResetInterface;

class ResettableCounter implements ResetInterface
{
    private $count = 0;

    public function count(Request $request): Response
    {
        return new Response((string) ++$this->count);
    }

    public function reset(): void
    {
        $this->count = 0;
    }
}
