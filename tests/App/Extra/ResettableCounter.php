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
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Service\ResetInterface;

class ResettableCounter implements ResetInterface
{
    private int $count = 0;

    #[Route('/count', methods: ['GET'])]
    public function count(Request $request): Response
    {
        return new Response((string) ++$this->count);
    }

    #[\Override]
    public function reset(): void
    {
        $this->count = 0;
    }
}
