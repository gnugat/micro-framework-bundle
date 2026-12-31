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

namespace tests\Gnugat\MicroFrameworkBundle\App\Extra;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

class FailingController
{
    #[Route('/forbidden', methods: ['GET'])]
    public function forbidden(Request $request): Response
    {
        throw new AccessDeniedHttpException('Not for you');
    }

    #[Route('/gone', methods: ['GET'])]
    public function gone(Request $request): Response
    {
        throw new GoneException('It is gone');
    }

    #[Route('/exception', methods: ['GET'])]
    public function exception(Request $request): Response
    {
        throw new \RuntimeException('Something private');
    }

    #[Route('/error', methods: ['GET'])]
    public function error(Request $request): Response
    {
        throw new \TypeError('Something private');
    }
}
