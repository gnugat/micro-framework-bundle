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
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

class CsrfController
{
    #[Route('/private/form', methods: ['GET'])]
    #[IsCsrfTokenValid('form', tokenSource: IsCsrfTokenValid::SOURCE_QUERY)]
    public function submit(Request $request): Response
    {
        return new Response('Submitted');
    }
}
