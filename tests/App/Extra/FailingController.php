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
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class FailingController
{
    public function forbidden(Request $request): Response
    {
        throw new AccessDeniedHttpException('Not for you');
    }

    public function exception(Request $request): Response
    {
        throw new \RuntimeException('Something private');
    }

    public function warning(Request $request): Response
    {
        trigger_error('Something deprecated', \E_USER_DEPRECATED);
        @trigger_error('Something silenced', \E_USER_WARNING);
        trigger_error('Something unexpected', \E_USER_WARNING);

        return new Response('Displayed');
    }
}
